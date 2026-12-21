<?php

namespace App\Services\VideoFactory;

use App\Enums\VideoAdType;
use App\Enums\VideoScenarioStatus;
use App\Models\VfPublicationMetric;
use App\Models\VfScenario;
use Illuminate\Support\Collection;

class VideoFactoryAnalyticsService
{
    /**
     * @return array<string, mixed>
     */
    public function librarySummary(): array
    {
        $scenarios = VfScenario::with(['category', 'genre', 'audience'])->get();
        $total = $scenarios->count();

        $byStatus = [];
        foreach (VideoScenarioStatus::cases() as $st) {
            $byStatus[$st->value] = $scenarios->where('status', $st)->count();
        }

        $adTargets = config('video_factory.ad_mix_targets', [
            'viral_entertainment' => 60,
            'soft_integration' => 25,
            'direct_promotion' => 15,
        ]);

        $byAdType = [];
        foreach (VideoAdType::cases() as $ad) {
            $count = $scenarios->where('ad_integration_type', $ad)->count();
            $byAdType[] = [
                'type' => $ad->label(),
                'key' => $ad->value,
                'count' => $count,
                'actual_pct' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
                'target_pct' => (int) ($adTargets[$ad->value] ?? 0),
            ];
        }

        return [
            'total' => $total,
            'approved' => $byStatus['approved'] ?? 0,
            'in_review' => $byStatus['in_review'] ?? 0,
            'draft' => $byStatus['draft'] ?? 0,
            'needs_revision' => $byStatus['needs_revision'] ?? 0,
            'published' => $byStatus['published'] ?? 0,
            'used' => $byStatus['used'] ?? 0,
            'top_tier_90_plus' => $scenarios->where('quality_score', '>=', 90)->count(),
            'avg_quality' => $total > 0 ? round((float) $scenarios->avg('quality_score'), 1) : 0.0,
            'avg_originality' => $total > 0 ? round((float) $scenarios->avg('originality_score'), 1) : 0.0,
            'by_ad_type' => $byAdType,
            'by_genre' => $this->countGroup($scenarios, fn ($s) => $s->genre?->name ?? 'Unassigned'),
            'by_category' => $this->countGroup($scenarios, fn ($s) => $s->category?->name ?? 'Unassigned'),
            'by_audience' => $this->countGroup($scenarios, fn ($s) => $s->audience?->name ?? 'Unassigned'),
            'by_language' => $this->countGroup($scenarios, fn ($s) => strtoupper((string) $s->language_code)),
            'by_product' => $this->countGroup($scenarios, fn ($s) => $s->product_focus ?: 'None (Pure Entertainment)'),
        ];
    }

    /**
     * Post-publication YouTube Shorts performance insights with minimum sample guard.
     *
     * @return array<string, mixed>
     */
    public function performanceInsights(): array
    {
        $minSamples = (int) config('video_factory.min_analytics_samples', 3);

        $metrics = VfPublicationMetric::with(['publication.scenario.genre', 'publication.scenario.audience'])->get();

        if ($metrics->isEmpty()) {
            return [
                'has_data' => false,
                'min_samples' => $minSamples,
                'total_samples' => 0,
                'total_views' => 0,
                'by_genre' => [],
                'by_structure' => [],
                'by_audience' => [],
                'by_language' => [],
                'by_ad_type' => [],
            ];
        }

        // Latest metric row per publication to avoid double counting snapshots
        $latestByPub = $metrics
            ->sortByDesc('recorded_at')
            ->groupBy('vf_publication_id')
            ->map(fn (Collection $rows) => $rows->first())
            ->values();

        return [
            'has_data' => true,
            'min_samples' => $minSamples,
            'total_samples' => $latestByPub->count(),
            'total_views' => (int) $latestByPub->sum('views'),
            'by_genre' => $this->aggregateMetrics($latestByPub, fn ($m) => $m->publication?->scenario?->genre?->name ?? 'Unknown', $minSamples),
            'by_structure' => $this->aggregateMetrics($latestByPub, fn ($m) => $m->publication?->scenario?->structure_type ?? 'Unknown', $minSamples),
            'by_audience' => $this->aggregateMetrics($latestByPub, fn ($m) => $m->publication?->scenario?->audience?->name ?? 'Unknown', $minSamples),
            'by_language' => $this->aggregateMetrics($latestByPub, fn ($m) => strtoupper((string) ($m->publication?->scenario?->language_code ?? 'EN')), $minSamples),
            'by_ad_type' => $this->aggregateMetrics($latestByPub, fn ($m) => $m->publication?->scenario?->ad_integration_type?->shortLabel() ?? 'Unknown', $minSamples),
        ];
    }

    /**
     * @param  Collection<int, VfScenario>  $items
     * @return list<array{label: string, count: int}>
     */
    private function countGroup(Collection $items, callable $keyResolver): array
    {
        return $items
            ->groupBy($keyResolver)
            ->map(fn (Collection $group, string $label) => [
                'label' => $label,
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, VfPublicationMetric>  $rows
     * @return list<array<string, mixed>>
     */
    private function aggregateMetrics(Collection $rows, callable $keyResolver, int $minSamples): array
    {
        return $rows
            ->groupBy($keyResolver)
            ->map(function (Collection $group, string $label) use ($minSamples): array {
                $count = $group->count();

                return [
                    'label' => $label,
                    'samples' => $count,
                    'sufficient_sample' => $count >= $minSamples,
                    'total_views' => (int) $group->sum('views'),
                    'avg_views' => round((float) $group->avg('views'), 0),
                    'avg_completion_pct' => round((float) $group->avg('completion_rate_pct'), 1),
                    'avg_duration_sec' => round((float) $group->avg('avg_view_duration_sec'), 2),
                    'total_subs' => (int) $group->sum('subscribers_gained'),
                    'total_conversions' => (int) $group->sum('conversions'),
                ];
            })
            ->sortByDesc('avg_views')
            ->values()
            ->all();
    }
}
