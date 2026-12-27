<?php

namespace App\Filament\Pages;

use App\Models\VfScenario;
use App\Services\VideoFactory\ScenarioComplianceValidator;
use App\Services\VideoFactory\ScenarioExportService;
use App\Services\VideoFactory\ScenarioQualityScorer;
use App\Services\VideoFactory\ScenarioSimilarityService;
use App\Services\VideoFactory\VideoFactoryAnalyticsService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VideoFactoryDashboardPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-film';
    protected static ?int $navigationSort = 1;
    protected static string $view = 'filament.pages.video-factory-dashboard';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.video_factory');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.pages.video_factory.nav');
    }

    public function getTitle(): string
    {
        return __('admin.pages.video_factory.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasPermission('video_factory.view') ?? false;
    }

    public function getLibrarySummary(): array
    {
        return app(VideoFactoryAnalyticsService::class)->librarySummary();
    }

    public function getPerformanceInsights(): array
    {
        return app(VideoFactoryAnalyticsService::class)->performanceInsights();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('audit_library')
                ->label(__('admin.pages.video_factory.audit_library'))
                ->icon('heroicon-o-shield-check')
                ->color('warning')
                ->visible(fn () => auth()->user()?->hasPermission('video_factory.update') ?? false)
                ->action(function (): void {
                    $summary = app(ScenarioSimilarityService::class)->auditAll(
                        app(ScenarioComplianceValidator::class),
                        app(ScenarioQualityScorer::class),
                    );

                    Notification::make()
                        ->title("Audit complete: {$summary['approval_eligible']}/{$summary['total']} eligible")
                        ->body("Duplicates: {$summary['duplicates']} | Low Quality: {$summary['low_quality']} | Safety Flags: {$summary['safety_flagged']} | Avg Quality: {$summary['avg_quality']}/100")
                        ->color(($summary['duplicates'] === 0 && $summary['safety_flagged'] === 0 && $summary['low_quality'] === 0) ? 'success' : 'warning')
                        ->send();
                }),
            Action::make('export_json')
                ->label(__('admin.pages.video_factory.export_json'))
                ->icon('heroicon-o-arrow-down-tray')
                ->action(function (): StreamedResponse {
                    $scenarios = VfScenario::with(['category', 'genre', 'audience', 'characters'])->orderBy('code')->get();
                    $json = app(ScenarioExportService::class)->toJson($scenarios);

                    return response()->streamDownload(fn () => print $json, 'vaultkey-video-factory-' . now()->format('Ymd-His') . '.json', [
                        'Content-Type' => 'application/json; charset=UTF-8',
                    ]);
                }),
            Action::make('export_csv')
                ->label(__('admin.pages.video_factory.export_csv'))
                ->icon('heroicon-o-table-cells')
                ->action(function (): StreamedResponse {
                    $scenarios = VfScenario::with(['category', 'genre', 'audience'])->orderBy('code')->get();
                    $csv = app(ScenarioExportService::class)->toCsv($scenarios);

                    return response()->streamDownload(fn () => print $csv, 'vaultkey-video-factory-' . now()->format('Ymd-His') . '.csv', [
                        'Content-Type' => 'text/csv; charset=UTF-8',
                    ]);
                }),
            Action::make('export_grok')
                ->label(__('admin.pages.video_factory.export_grok'))
                ->icon('heroicon-o-sparkles')
                ->color('primary')
                ->action(function (): StreamedResponse {
                    $scenarios = VfScenario::orderBy('code')->get();
                    $txt = app(ScenarioExportService::class)->toCombinedGrokPromptsTxt($scenarios);

                    return response()->streamDownload(fn () => print $txt, 'vaultkey-grok-prompts-' . now()->format('Ymd-His') . '.txt', [
                        'Content-Type' => 'text/plain; charset=UTF-8',
                    ]);
                }),
        ];
    }
}
