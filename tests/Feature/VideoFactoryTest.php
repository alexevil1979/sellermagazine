<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\VideoAdType;
use App\Enums\VideoPublicationStatus;
use App\Enums\VideoScenarioStatus;
use App\Models\User;
use App\Models\VfAudience;
use App\Models\VfCategory;
use App\Models\VfCharacter;
use App\Models\VfLanguage;
use App\Models\VfPublication;
use App\Models\VfPublicationMetric;
use App\Models\VfScenario;
use App\Services\VideoFactory\ScenarioComplianceValidator;
use App\Services\VideoFactory\ScenarioExportService;
use App\Services\VideoFactory\ScenarioImportService;
use App\Services\VideoFactory\ScenarioQualityScorer;
use App\Services\VideoFactory\ScenarioSimilarityService;
use App\Services\VideoFactory\ScenarioVariantService;
use App\Services\VideoFactory\VideoFactoryAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VideoFactoryTest extends TestCase
{
    use RefreshDatabase;

    private function seedFactory(): void
    {
        $importer = app(ScenarioImportService::class);
        $importer->seedTaxonomyAndCharacters();
        $importer->importBatchFile(database_path('data/video_factory/batches/batch_001_demo_30.json'));
    }

    public function test_taxonomy_character_bible_and_batch_30_import_cleanly(): void
    {
        $this->seedFactory();

        $this->assertSame(8, VfCategory::count());
        $this->assertSame(15, VfAudience::count());
        $this->assertSame(6, VfLanguage::count());
        $this->assertSame(18, VfCharacter::count());
        $this->assertSame(6, VfCharacter::distinct('universe')->count('universe'));
        $this->assertSame(30, VfScenario::count());

        $audit = app(ScenarioSimilarityService::class)->auditAll(
            app(ScenarioComplianceValidator::class),
            app(ScenarioQualityScorer::class),
        );

        $this->assertSame(30, $audit['total']);
        $this->assertSame(0, $audit['safety_flagged'], 'Expected zero compliance flags across showcase 30.');
        $this->assertSame(0, $audit['duplicates'], 'Expected zero duplicates across showcase 30.');
        $this->assertSame(0, $audit['low_quality'], 'Expected all 30 showcase scenarios >= 75 quality score.');
        $this->assertSame(30, $audit['approval_eligible']);

        $this->assertSame(18, VfScenario::where('ad_integration_type', VideoAdType::ViralEntertainment->value)->count());
        $this->assertSame(8, VfScenario::where('ad_integration_type', VideoAdType::SoftIntegration->value)->count());
        $this->assertSame(4, VfScenario::where('ad_integration_type', VideoAdType::DirectPromotion->value)->count());

        $this->assertSame(6, VfScenario::distinct('language_code')->count('language_code'));
    }

    public function test_export_formats_produce_standalone_grok_prompt_and_structured_outputs(): void
    {
        $this->seedFactory();
        $exporter = app(ScenarioExportService::class);
        $scenario = VfScenario::firstOrFail();

        $standalone = $exporter->toStandaloneGrokPrompt($scenario);
        $this->assertSame(trim($scenario->grok_prompt), $standalone);
        $this->assertStringNotContainsString('VAULTKEY DIGITAL —', $standalone);

        $txt = $exporter->toTxt($scenario);
        $this->assertStringContainsString($scenario->code, $txt);
        $this->assertStringContainsString('GROK IMAGINE PROMPT:', $txt);

        $md = $exporter->toMarkdown($scenario);
        $this->assertStringContainsString("# {$scenario->code}", $md);

        $json = json_decode($exporter->toJson(VfScenario::take(3)->get()), true);
        $this->assertCount(3, $json);

        $csv = $exporter->toCsv(VfScenario::take(3)->get());
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Grok Prompt', $csv);
    }

    public function test_variant_service_duplicates_and_creates_localized_adaptation_drafts(): void
    {
        $this->seedFactory();
        $source = VfScenario::where('code', 'VK-SH-0001')->firstOrFail();
        $variants = app(ScenarioVariantService::class);

        $dup = $variants->duplicateAsNewIdea($source);
        $this->assertSame('VK-SH-0031', $dup->code);
        $this->assertSame(VideoScenarioStatus::Draft, $dup->status);
        $this->assertSame($source->id, $dup->source_scenario_id);

        $localized = $variants->createLocalizedDraft($source, 'tr');
        $this->assertSame('VK-SH-0032', $localized->code);
        $this->assertSame('tr', $localized->language_code);
        $this->assertSame('tr', $localized->yt_channel_language);
        $this->assertStringContainsString('[TR]', $localized->title);
    }

    public function test_publication_metrics_analytics_applies_minimum_sample_guard(): void
    {
        $this->seedFactory();
        $scenario = VfScenario::firstOrFail();

        $pub = VfPublication::create([
            'vf_scenario_id' => $scenario->id,
            'channel_name' => 'VaultKey Digital Shorts',
            'channel_language' => 'en',
            'scheduled_for' => now()->addDay(),
            'status' => VideoPublicationStatus::Published,
        ]);

        VfPublicationMetric::create([
            'vf_publication_id' => $pub->id,
            'recorded_at' => now()->toDateString(),
            'views' => 12500,
            'avg_view_duration_sec' => 13.4,
            'completion_rate_pct' => 89.2,
            'likes' => 940,
            'comments' => 52,
            'subscribers_gained' => 38,
            'clicks' => 19,
            'conversions' => 3,
        ]);

        $insights = app(VideoFactoryAnalyticsService::class)->performanceInsights();
        $this->assertTrue($insights['has_data']);
        $this->assertSame(12500, $insights['total_views']);
        $this->assertFalse($insights['by_genre'][0]['sufficient_sample']);
    }

    public function test_rbac_boundaries_restrict_video_factory_to_admin_and_manager_roles(): void
    {
        $superAdmin = User::create(['name' => 'SA', 'email' => 'sa@vf.test', 'password' => Hash::make('Secret123!'), 'role' => UserRole::SuperAdmin, 'is_active' => true]);
        $admin = User::create(['name' => 'AD', 'email' => 'ad@vf.test', 'password' => Hash::make('Secret123!'), 'role' => UserRole::Administrator, 'is_active' => true]);
        $manager = User::create(['name' => 'MG', 'email' => 'mg@vf.test', 'password' => Hash::make('Secret123!'), 'role' => UserRole::Manager, 'is_active' => true]);
        $support = User::create(['name' => 'SP', 'email' => 'sp@vf.test', 'password' => Hash::make('Secret123!'), 'role' => UserRole::Support, 'is_active' => true]);
        $accountant = User::create(['name' => 'AC', 'email' => 'ac@vf.test', 'password' => Hash::make('Secret123!'), 'role' => UserRole::Accountant, 'is_active' => true]);

        $this->seedFactory();
        $scenario = VfScenario::firstOrFail();

        $this->assertTrue($superAdmin->can('viewAny', VfScenario::class));
        $this->assertTrue($admin->can('create', VfScenario::class));
        $this->assertTrue($manager->can('update', $scenario));
        $this->assertFalse($support->can('viewAny', VfScenario::class));
        $this->assertFalse($support->can('update', $scenario));
        $this->assertFalse($accountant->can('viewAny', VfScenario::class));
        $this->assertFalse($accountant->can('update', $scenario));
    }
}
