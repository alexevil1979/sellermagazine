<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        @if(auth()->user()?->hasPermission('settings.update'))
            <div>
                <x-filament::button type="submit">
                    Save Settings
                </x-filament::button>
            </div>
        @endif
    </form>
</x-filament-panels::page>
