<x-filament-panels::page>
    @php
        $summary = $this->getLibrarySummary();
        $insights = $this->getPerformanceInsights();
    @endphp

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <x-filament::section>
            <div class="text-xs uppercase tracking-wider text-gray-400">Total Scenarios</div>
            <div class="text-3xl font-bold text-primary-400 mt-1">{{ $summary['total'] }}</div>
            <div class="text-xs text-gray-400 mt-1">Target library: 1,000</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs uppercase tracking-wider text-gray-400">Approved / Used</div>
            <div class="text-3xl font-bold text-success-400 mt-1">{{ $summary['approved'] + $summary['used'] }}</div>
            <div class="text-xs text-gray-400 mt-1">In Review: {{ $summary['in_review'] }} · Draft: {{ $summary['draft'] }}</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs uppercase tracking-wider text-gray-400">Avg Quality / Originality</div>
            <div class="text-3xl font-bold text-info-400 mt-1">{{ $summary['avg_quality'] }} / {{ $summary['avg_originality'] }}</div>
            <div class="text-xs text-gray-400 mt-1">Top-tier (90+): {{ $summary['top_tier_90_plus'] }}</div>
        </x-filament::section>

        <x-filament::section>
            <div class="text-xs uppercase tracking-wider text-gray-400">Needs Revision / Published</div>
            <div class="text-3xl font-bold {{ $summary['needs_revision'] > 0 ? 'text-danger-400' : 'text-success-400' }} mt-1">
                {{ $summary['needs_revision'] }} / {{ $summary['published'] }}
            </div>
            <div class="text-xs text-gray-400 mt-1">Gate: score ≥ 75, sim &lt; 0.45</div>
        </x-filament::section>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
        <x-filament::section heading="Ad Integration Mix (Target vs Actual)">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-gray-400 border-b border-white/10">
                        <tr>
                            <th class="py-2">Integration Type</th>
                            <th class="py-2 text-right">Count</th>
                            <th class="py-2 text-right">Actual %</th>
                            <th class="py-2 text-right">Target %</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($summary['by_ad_type'] as $row)
                            <tr class="border-b border-white/5">
                                <td class="py-2">{{ $row['type'] }}</td>
                                <td class="py-2 text-right font-mono">{{ $row['count'] }}</td>
                                <td class="py-2 text-right font-mono">{{ $row['actual_pct'] }}%</td>
                                <td class="py-2 text-right font-mono text-gray-400">{{ $row['target_pct'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section heading="By Language & Product Focus">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <div class="text-xs uppercase text-gray-400 mb-2">Languages</div>
                    @foreach($summary['by_language'] as $row)
                        <div class="flex justify-between text-sm py-1 border-b border-white/5">
                            <span class="font-mono">{{ $row['label'] }}</span>
                            <span class="font-mono text-primary-400">{{ $row['count'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div>
                    <div class="text-xs uppercase text-gray-400 mb-2">Product Focus</div>
                    @foreach(array_slice($summary['by_product'], 0, 8) as $row)
                        <div class="flex justify-between text-sm py-1 border-b border-white/5">
                            <span class="truncate pr-2">{{ $row['label'] }}</span>
                            <span class="font-mono text-info-400">{{ $row['count'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-filament::section>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
        <x-filament::section heading="By Creative Direction & Genre">
            <div class="space-y-1 text-sm max-h-72 overflow-y-auto">
                @foreach($summary['by_category'] as $row)
                    <div class="flex justify-between py-1 border-b border-white/5">
                        <span>{{ $row['label'] }}</span>
                        <span class="font-mono text-primary-400">{{ $row['count'] }}</span>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        <x-filament::section heading="By Target Audience">
            <div class="space-y-1 text-sm max-h-72 overflow-y-auto">
                @foreach($summary['by_audience'] as $row)
                    <div class="flex justify-between py-1 border-b border-white/5">
                        <span>{{ $row['label'] }}</span>
                        <span class="font-mono text-info-400">{{ $row['count'] }}</span>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    </div>

    <x-filament::section class="mt-4" heading="Post-Publication YouTube Shorts Performance Insights">
        @if(! $insights['has_data'])
            <div class="text-sm text-gray-400">
                No YouTube Shorts metrics logged yet. Record post-publication statistics inside
                <strong>Publishing Calendar → Metrics</strong>. Rankings require at least
                <strong>{{ $insights['min_samples'] }}</strong> published samples per group before drawing conclusions.
            </div>
        @else
            <div class="text-sm text-gray-300 mb-3">
                Samples analyzed: <strong>{{ $insights['total_samples'] }}</strong> · Total views: <strong>{{ number_format($insights['total_views']) }}</strong>
                (minimum reliable sample size: {{ $insights['min_samples'] }}).
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div>
                    <div class="text-xs uppercase text-gray-400 mb-2">By Genre</div>
                    @foreach($insights['by_genre'] as $row)
                        <div class="flex justify-between py-1 border-b border-white/5">
                            <span>{{ $row['label'] }} @if(! $row['sufficient_sample'])<span class="text-xs text-warning-400">(low sample: {{ $row['samples'] }})</span>@endif</span>
                            <span class="font-mono">{{ number_format($row['avg_views']) }} avg · {{ $row['avg_completion_pct'] }}%</span>
                        </div>
                    @endforeach
                </div>
                <div>
                    <div class="text-xs uppercase text-gray-400 mb-2">By Ad Integration Type</div>
                    @foreach($insights['by_ad_type'] as $row)
                        <div class="flex justify-between py-1 border-b border-white/5">
                            <span>{{ $row['label'] }} @if(! $row['sufficient_sample'])<span class="text-xs text-warning-400">(low sample: {{ $row['samples'] }})</span>@endif</span>
                            <span class="font-mono">{{ number_format($row['avg_views']) }} avg · {{ $row['total_conversions'] }} conv</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
