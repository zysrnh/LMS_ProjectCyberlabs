@props(['compact' => false])

<form method="POST" action="{{ route('language.switch') }}" aria-label="{{ __('ui.language') }}" class="inline-flex shrink-0 items-center rounded-xl border border-blue-100 bg-white/90 p-1 text-xs font-semibold shadow-sm">
    @csrf
    @foreach (['id' => 'ID', 'en' => 'EN'] as $locale => $label)
        <button type="submit" name="locale" value="{{ $locale }}" aria-label="{{ $locale === 'id' ? 'Bahasa Indonesia' : 'English' }}" aria-pressed="{{ app()->getLocale() === $locale ? 'true' : 'false' }}"
            @class(['rounded-lg px-2.5 py-1.5 transition duration-150 motion-safe:hover:-translate-y-0.5 motion-safe:active:scale-95 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-500', 'bg-[#EEF5FC] text-[#1860C3] ring-1 ring-inset ring-[#D7E6FA]' => app()->getLocale() === $locale, 'text-slate-600 hover:bg-blue-50' => app()->getLocale() !== $locale])>{{ $label }}</button>
    @endforeach
</form>
