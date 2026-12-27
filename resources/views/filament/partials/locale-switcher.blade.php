@php
    $adminLocales = (array) config('admin.locales', ['ru' => 'RU', 'en' => 'EN']);
    $activeAdminLocale = app()->getLocale();
@endphp
<div class="flex items-center gap-1 rounded-lg border border-white/10 bg-white/5 p-0.5 text-xs me-2">
    @foreach($adminLocales as $code => $label)
        <form method="POST" action="{{ route('admin.locale.switch') }}" class="inline">
            @csrf
            <input type="hidden" name="locale" value="{{ $code }}">
            <button
                type="submit"
                class="px-2 py-1 rounded-md font-semibold transition {{ $activeAdminLocale === $code ? 'bg-cyan-500 text-gray-950' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}"
                title="{{ strtoupper($code) }}"
            >
                {{ $label }}
            </button>
        </form>
    @endforeach
</div>
