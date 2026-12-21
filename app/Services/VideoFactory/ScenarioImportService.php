<?php

namespace App\Services\VideoFactory;

use App\Enums\VideoAdType;
use App\Enums\VideoScenarioStatus;
use App\Models\VfAudience;
use App\Models\VfCampaign;
use App\Models\VfCategory;
use App\Models\VfCharacter;
use App\Models\VfGenre;
use App\Models\VfLanguage;
use App\Models\VfScenario;
use App\Services\Audit\AuditLogService;
use RuntimeException;

class ScenarioImportService
{
    public function __construct(
        private readonly ScenarioComplianceValidator $complianceValidator,
        private readonly ScenarioSimilarityService $similarityService,
        private readonly ScenarioQualityScorer $qualityScorer,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @return array<string, int>
     */
    public function seedTaxonomyAndCharacters(): array
    {
        $basePath = (string) config('video_factory.data_path', database_path('data/video_factory'));
        $taxonomy = $this->readJson($basePath . '/taxonomy.json');
        $characters = $this->readJson($basePath . '/characters.json');

        $counts = [
            'categories' => 0,
            'genres' => 0,
            'audiences' => 0,
            'languages' => 0,
            'campaigns' => 0,
            'characters' => 0,
        ];

        foreach ($taxonomy['categories'] ?? [] as $cat) {
            $category = VfCategory::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'code' => $cat['code'],
                    'name' => $cat['name'],
                    'name_ru' => $cat['name_ru'] ?? null,
                    'description' => $cat['description'] ?? null,
                    'sort_order' => (int) ($cat['sort_order'] ?? 0),
                    'is_active' => true,
                ]
            );
            $counts['categories']++;

            foreach ($cat['genres'] ?? [] as $g) {
                VfGenre::updateOrCreate(
                    ['slug' => $g['slug']],
                    [
                        'vf_category_id' => $category->id,
                        'name' => $g['name'],
                        'description' => $g['description'] ?? null,
                        'is_active' => true,
                    ]
                );
                $counts['genres']++;
            }
        }

        foreach ($taxonomy['audiences'] ?? [] as $aud) {
            VfAudience::updateOrCreate(
                ['slug' => $aud['slug']],
                [
                    'name' => $aud['name'],
                    'age_segment' => $aud['age_segment'] ?? null,
                    'interests_summary' => $aud['interests_summary'] ?? null,
                    'humor_preferences' => $aud['humor_preferences'] ?? null,
                    'is_active' => true,
                ]
            );
            $counts['audiences']++;
        }

        foreach ($taxonomy['languages'] ?? [] as $lang) {
            VfLanguage::updateOrCreate(
                ['code' => $lang['code']],
                [
                    'name' => $lang['name'],
                    'native_name' => $lang['native_name'],
                    'direction' => $lang['direction'] ?? 'ltr',
                    'cultural_notes' => $lang['cultural_notes'] ?? null,
                    'default_cta' => $lang['default_cta'] ?? null,
                    'is_primary' => (bool) ($lang['is_primary'] ?? false),
                    'is_active' => true,
                ]
            );
            $counts['languages']++;
        }

        foreach ($taxonomy['campaigns'] ?? [] as $camp) {
            VfCampaign::updateOrCreate(
                ['slug' => $camp['slug']],
                [
                    'name' => $camp['name'],
                    'goal' => $camp['goal'] ?? null,
                    'ad_type_target' => $camp['ad_type_target'] ?? null,
                    'target_product_line' => $camp['target_product_line'] ?? null,
                    'status' => $camp['status'] ?? 'active',
                    'notes' => $camp['notes'] ?? null,
                ]
            );
            $counts['campaigns']++;
        }

        foreach ($characters['characters'] ?? [] as $ch) {
            VfCharacter::updateOrCreate(
                ['code' => $ch['code']],
                [
                    'name' => $ch['name'],
                    'universe' => $ch['universe'],
                    'archetype' => $ch['archetype'],
                    'is_parody_archetype' => (bool) ($ch['is_parody_archetype'] ?? false),
                    'age_range' => $ch['age_range'] ?? null,
                    'appearance' => $ch['appearance'],
                    'hairstyle' => $ch['hairstyle'] ?? null,
                    'wardrobe' => $ch['wardrobe'],
                    'voice_type' => $ch['voice_type'] ?? null,
                    'mannerisms' => $ch['mannerisms'] ?? null,
                    'personality' => $ch['personality'] ?? null,
                    'typical_emotions' => $ch['typical_emotions'] ?? [],
                    'visual_reference_prompt' => $ch['visual_reference_prompt'] ?? null,
                    'rights_clearance_note' => $ch['rights_clearance_note'] ?? 'Original fictional character created for VaultKey Digital. No real celebrity likeness.',
                    'is_active' => true,
                ]
            );
            $counts['characters']++;
        }

        return $counts;
    }

    /**
     * @return array{imported: int, updated: int, skipped: int, safety_flagged: int, duplicates: int, below_threshold: int}
     */
    public function importBatchFile(string $filePath): array
    {
        $payload = $this->readJson($filePath);
        $items = $payload['scenarios'] ?? $payload;
        if (! is_array($items)) {
            throw new RuntimeException("Invalid batch JSON structure in {$filePath}");
        }

        $categories = VfCategory::pluck('id', 'slug');
        $genres = VfGenre::pluck('id', 'slug');
        $audiences = VfAudience::pluck('id', 'slug');
        $campaigns = VfCampaign::pluck('id', 'slug');
        $characters = VfCharacter::get()->keyBy('code');

        $stats = [
            'imported' => 0,
            'updated' => 0,
            'skipped' => 0,
            'safety_flagged' => 0,
            'duplicates' => 0,
            'below_threshold' => 0,
        ];

        $batchNumber = (int) ($payload['batch_number'] ?? 1);
        $defaultCampaignSlug = $payload['campaign_slug'] ?? null;

        foreach ($items as $item) {
            if (! is_array($item) || empty($item['code'])) {
                $stats['skipped']++;
                continue;
            }

            $categoryId = $categories[$item['category'] ?? ''] ?? null;
            $genreId = $genres[$item['genre'] ?? ''] ?? null;
            $audienceId = $audiences[$item['audience'] ?? ''] ?? null;
            if (! $categoryId || ! $genreId || ! $audienceId) {
                throw new RuntimeException("Scenario {$item['code']} references unknown taxonomy slug.");
            }

            $campaignSlug = $item['campaign'] ?? $defaultCampaignSlug;
            $campaignId = $campaignSlug ? ($campaigns[$campaignSlug] ?? null) : null;

            $existing = VfScenario::withTrashed()->where('code', $item['code'])->first();

            $charCodes = is_array($item['characters'] ?? null) ? $item['characters'] : [];
            $usesParody = false;
            $pivotSync = [];
            foreach ($charCodes as $entry) {
                $charCode = is_array($entry) ? ($entry['code'] ?? '') : (string) $entry;
                $role = is_array($entry) ? ($entry['role'] ?? null) : null;
                if ($charCode !== '' && $characters->has($charCode)) {
                    $charModel = $characters->get($charCode);
                    if ($charModel->is_parody_archetype) {
                        $usesParody = true;
                    }
                    $pivotSync[$charModel->id] = ['role_in_scene' => $role];
                }
            }

            $simResult = $this->similarityService->checkAgainstLibrary($item, $existing?->id);
            $compliance = $this->complianceValidator->validate($item, $usesParody);
            $scoreResult = $this->qualityScorer->score($item, $simResult['originality_score']);

            $status = VideoScenarioStatus::from($item['status'] ?? VideoScenarioStatus::InReview->value);
            if ($simResult['is_duplicate'] || ! $compliance['passed'] || ! $scoreResult['meets_threshold']) {
                $status = VideoScenarioStatus::NeedsRevision;
            }

            if ($simResult['is_duplicate']) {
                $stats['duplicates']++;
            }
            if (! $compliance['passed']) {
                $stats['safety_flagged']++;
            }
            if (! $scoreResult['meets_threshold']) {
                $stats['below_threshold']++;
            }

            $attributes = [
                'code' => $item['code'],
                'title' => $item['title'],
                'vf_category_id' => $categoryId,
                'vf_genre_id' => $genreId,
                'vf_audience_id' => $audienceId,
                'vf_campaign_id' => $campaignId,
                'product_focus' => $item['product_focus'] ?? null,
                'age_segment' => $item['age_segment'] ?? null,
                'geography' => $item['geography'] ?? null,
                'language_code' => $item['language_code'] ?? 'en',
                'dialogue_language' => $item['dialogue_language'] ?? ($item['language_code'] ?? 'en'),
                'adaptable_languages' => $item['adaptable_languages'] ?? ['en', 'ru', 'tr', 'ar', 'fa', 'zh'],
                'humor_style' => $item['humor_style'] ?? null,
                'emotional_effect' => $item['emotional_effect'] ?? null,
                'core_idea' => $item['core_idea'],
                'plot_summary' => $item['plot_summary'],
                'structure_type' => $item['structure_type'] ?? 'classic_5_beat',
                'timeline_beats' => $item['timeline_beats'] ?? [],
                'characters_summary' => $item['characters_summary'] ?? null,
                'character_appearance' => $item['character_appearance'] ?? null,
                'wardrobe' => $item['wardrobe'] ?? null,
                'location' => $item['location'],
                'visual_style' => $item['visual_style'],
                'camera_movement' => $item['camera_movement'],
                'lighting' => $item['lighting'],
                'color_palette' => $item['color_palette'],
                'dialogues' => $item['dialogues'] ?? [],
                'sound_effects' => $item['sound_effects'] ?? null,
                'music_mood' => $item['music_mood'] ?? null,
                'hook_opening' => $item['hook_opening'],
                'punchline' => $item['punchline'],
                'final_frame' => $item['final_frame'],
                'cta' => $item['cta'] ?? null,
                'grok_prompt' => $item['grok_prompt'],
                'negative_prompt' => $item['negative_prompt'] ?? null,
                'publish_format' => $item['publish_format'] ?? 'YouTube Shorts 9:16 (15s)',
                'yt_title' => $item['yt_title'],
                'yt_alt_titles' => $item['yt_alt_titles'] ?? [],
                'yt_description' => $item['yt_description'] ?? null,
                'yt_hashtags' => $item['yt_hashtags'] ?? [],
                'yt_keywords' => $item['yt_keywords'] ?? [],
                'yt_pinned_comment' => $item['yt_pinned_comment'] ?? null,
                'yt_channel_language' => $item['yt_channel_language'] ?? ($item['language_code'] ?? 'en'),
                'yt_category' => $item['yt_category'] ?? 'Entertainment',
                'series_name' => $item['series_name'] ?? null,
                'ad_integration_type' => VideoAdType::from($item['ad_integration_type'] ?? VideoAdType::ViralEntertainment->value),
                'ad_integration_details' => $item['ad_integration_details'] ?? null,
                'status' => $status,
                'originality_score' => $simResult['originality_score'],
                'quality_score' => $scoreResult['total'],
                'quality_breakdown' => $scoreResult['breakdown'],
                'similarity_max_score' => $simResult['max_similarity'],
                'most_similar_scenario_id' => $simResult['most_similar_scenario_id'],
                'content_fingerprint' => $simResult['fingerprint'],
                'rights_safety_checked' => true,
                'rights_safety_flags' => $compliance['flags'],
                'synthetic_disclosure_required' => $compliance['synthetic_disclosure_required'],
                'batch_number' => (int) ($item['batch_number'] ?? $batchNumber),
            ];

            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }
                $existing->update($attributes);
                $scenario = $existing;
                $stats['updated']++;
            } else {
                $scenario = VfScenario::create($attributes);
                $stats['imported']++;
            }

            if ($pivotSync !== []) {
                $scenario->characters()->sync($pivotSync);
            }
        }

        $this->auditLogService->log(
            action: 'video_factory.batch_imported',
            newValues: array_merge(['file' => basename($filePath)], $stats),
            actorType: auth()->check() ? 'user' : 'system',
            actor: auth()->user(),
        );

        return $stats;
    }

    /**
     * @return array<string, mixed>
     */
    private function readJson(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("Video Factory JSON file not found: {$path}");
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded)) {
            throw new RuntimeException("Failed to decode JSON file: {$path}");
        }

        return $decoded;
    }
}
