<?php

namespace App\Services\VideoFactory;

use App\Enums\VideoScenarioStatus;
use App\Models\VfLanguage;
use App\Models\VfScenario;

class ScenarioVariantService
{
    public function __construct(
        private readonly ScenarioSimilarityService $similarityService,
        private readonly ScenarioQualityScorer $qualityScorer,
        private readonly ScenarioComplianceValidator $complianceValidator,
    ) {
    }

    public function nextScenarioCode(): string
    {
        $maxNum = 0;
        VfScenario::withTrashed()
            ->pluck('code')
            ->each(function (string $code) use (&$maxNum): void {
                if (preg_match('/VK-SH-(\d+)/', $code, $m) === 1) {
                    $num = (int) $m[1];
                    if ($num > $maxNum) {
                        $maxNum = $num;
                    }
                }
            });

        return sprintf('VK-SH-%04d', $maxNum + 1);
    }

    public function duplicateAsNewIdea(VfScenario $source, ?int $userId = null): VfScenario
    {
        $copy = $source->replicate([
            'code', 'status', 'approved_by', 'approved_at', 'used_at',
            'similarity_max_score', 'most_similar_scenario_id', 'content_fingerprint',
        ]);
        $copy->code = $this->nextScenarioCode();
        $copy->title = $source->title . ' (Variant Draft)';
        $copy->status = VideoScenarioStatus::Draft;
        $copy->source_scenario_id = $source->id;
        $copy->created_by = $userId;
        $copy->approved_by = null;
        $copy->approved_at = null;
        $copy->used_at = null;
        $copy->save();

        $pivot = [];
        foreach ($source->characters as $char) {
            $pivot[$char->id] = ['role_in_scene' => $char->pivot?->role_in_scene];
        }
        if ($pivot !== []) {
            $copy->characters()->sync($pivot);
        }

        $this->rescore($copy);

        return $copy->fresh();
    }

    public function createLocalizedDraft(VfScenario $source, string $targetLang, ?int $userId = null): VfScenario
    {
        $lang = VfLanguage::where('code', $targetLang)->first();
        $codeSuffix = strtoupper($targetLang);

        $copy = $source->replicate([
            'code', 'status', 'approved_by', 'approved_at', 'used_at',
        ]);
        $copy->code = $this->nextScenarioCode();
        $copy->title = "[{$codeSuffix}] " . $source->title;
        $copy->language_code = $targetLang;
        $copy->dialogue_language = $targetLang;
        $copy->yt_channel_language = $targetLang;
        $copy->cta = $lang?->default_cta ?: $source->cta;
        $copy->ad_integration_details = trim(
            (string) $source->ad_integration_details
            . " | Localization draft ({$targetLang}): adapt joke culturally, do NOT translate literally."
        );
        $copy->status = VideoScenarioStatus::Draft;
        $copy->source_scenario_id = $source->id;
        $copy->created_by = $userId;
        $copy->approved_by = null;
        $copy->approved_at = null;
        $copy->used_at = null;
        $copy->save();

        $pivot = [];
        foreach ($source->characters as $char) {
            $pivot[$char->id] = ['role_in_scene' => $char->pivot?->role_in_scene];
        }
        if ($pivot !== []) {
            $copy->characters()->sync($pivot);
        }

        $this->rescore($copy);

        return $copy->fresh();
    }

    public function regeneratePromptFromFields(VfScenario $scenario): string
    {
        $beatsText = collect($scenario->timeline_beats ?? [])
            ->map(fn ($b) => "[{$b['range']}s] {$b['action']}")
            ->implode(' ');

        $dialogueText = collect($scenario->dialogues ?? [])
            ->map(fn ($d) => "{$d['speaker']} speaks with {$d['delivery']} delivery and accurate lip-sync: \"{$d['line']}\"")
            ->implode(' ');

        $prompt = "Vertical 9:16 video, exactly 15 seconds, high-resolution cinematic social short. "
            . "Characters: {$scenario->characters_summary}. Appearance: {$scenario->character_appearance}. "
            . "Wardrobe: {$scenario->wardrobe}. Location: {$scenario->location}. "
            . "Visual style: {$scenario->visual_style}. Color palette: {$scenario->color_palette}. "
            . "Lighting: {$scenario->lighting}. Camera movement: {$scenario->camera_movement}. "
            . "Action timeline: {$beatsText}. "
            . ($dialogueText !== '' ? "Dialogue: {$dialogueText}. " : 'Visual comedy only, no voiceover or spoken dialogue. ')
            . "Audio & SFX: {$scenario->sound_effects}. Music mood: {$scenario->music_mood}. "
            . "Final frame: {$scenario->final_frame}. "
            . 'No on-screen paragraphs, no subtitles burned into the video, no watermarks or distorted faces.';

        $scenario->grok_prompt = $prompt;
        $scenario->save();

        $this->rescore($scenario);

        return $prompt;
    }

    public function rescore(VfScenario $scenario): void
    {
        $scenario->loadMissing('characters');
        $sim = $this->similarityService->checkAgainstLibrary($scenario, (int) $scenario->id);
        $usesParody = $scenario->characters->contains(fn ($c) => (bool) $c->is_parody_archetype);
        $compliance = $this->complianceValidator->validate($scenario, $usesParody);
        $score = $this->qualityScorer->score($scenario, $sim['originality_score']);

        $scenario->updateQuietly([
            'similarity_max_score' => $sim['max_similarity'],
            'most_similar_scenario_id' => $sim['most_similar_scenario_id'],
            'originality_score' => $sim['originality_score'],
            'content_fingerprint' => $sim['fingerprint'],
            'quality_score' => $score['total'],
            'quality_breakdown' => $score['breakdown'],
            'rights_safety_checked' => true,
            'rights_safety_flags' => $compliance['flags'],
            'synthetic_disclosure_required' => $compliance['synthetic_disclosure_required'],
        ]);
    }
}
