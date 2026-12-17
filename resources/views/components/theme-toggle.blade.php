@props(['compact' => false])

<button
    type="button"
    x-data="{
        dark: document.documentElement.classList.contains('dark'),
        toggle() {
            this.dark = !this.dark;
            document.documentElement.classList.toggle('dark', this.dark);
            localStorage.setItem('lms_theme', this.dark ? 'dark' : 'light');
        }
    }"
    @click="toggle()"
    :title="dark ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap'"
    :aria-label="dark ? 'Mode Terang' : 'Mode Gelap'"
    {{ $attributes->merge([
        'class' => 'inline-flex items-center justify-center gap-1.5 rounded-full border border-[#E5ECF6] bg-white text-gray-600 transition-all duration-200 hover:border-[#71A9DB] hover:bg-[#EEF5FC] hover:text-[#1860C3] focus:outline-none dark:border-[#24324B] dark:bg-[#151F32] dark:text-slate-200 dark:hover:border-sky-500 dark:hover:bg-[#1E293B] ' . ($compact ? 'h-8 w-8' : 'h-8 px-3 text-[12px] font-medium')
    ]) }}
>
    <svg x-show="!dark" class="h-4 w-4 shrink-0 text-[#1860C3]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z"/>
    </svg>
    <svg x-show="dark" x-cloak class="h-4 w-4 shrink-0 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z"/>
    </svg>
    @unless ($compact)
        <span x-text="dark ? 'Terang' : 'Gelap'" class="hidden sm:inline"></span>
    @endunless
</button>
