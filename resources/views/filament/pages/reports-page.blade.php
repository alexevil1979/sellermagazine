<x-filament-panels::page>
    <div class="grid gap-4 md:grid-cols-3 mb-6">
        <div>
            <label class="text-sm font-medium">{{ __('admin.pages.reports.from_date') }}</label>
            <input type="date" wire:model.live="dateFrom" class="fi-input block w-full rounded-lg border-gray-700 bg-gray-900 text-sm">
        </div>
        <div>
            <label class="text-sm font-medium">{{ __('admin.pages.reports.to_date') }}</label>
            <input type="date" wire:model.live="dateTo" class="fi-input block w-full rounded-lg border-gray-700 bg-gray-900 text-sm">
        </div>
        <div class="flex items-end">
            <x-filament::button wire:click="exportCsv" icon="heroicon-o-arrow-down-tray">
                {{ __('admin.pages.reports.export_csv') }}
            </x-filament::button>
        </div>
    </div>

    @php($metrics = $this->getMetrics())

    <div class="grid gap-4 md:grid-cols-4">
        <x-filament::section>
            <div class="text-xs text-gray-400">{{ __('admin.pages.reports.revenue') }}</div>
            <div class="text-2xl font-bold text-success-500">${{ number_format($metrics['revenue_usd'], 2) }}</div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-xs text-gray-400">{{ __('admin.pages.reports.paid_total') }}</div>
            <div class="text-2xl font-bold">{{ $metrics['orders_paid'] }} / {{ $metrics['orders_total'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-xs text-gray-400">{{ __('admin.pages.reports.avg_check') }}</div>
            <div class="text-2xl font-bold">${{ number_format($metrics['average_check_usd'], 2) }}</div>
        </x-filament::section>
        <x-filament::section>
            <div class="text-xs text-gray-400">{{ __('admin.pages.reports.refunds') }}</div>
            <div class="text-2xl font-bold text-warning-500">{{ $metrics['refunds_count'] }} (${{ number_format($metrics['refunds_total_usd'], 2) }})</div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
