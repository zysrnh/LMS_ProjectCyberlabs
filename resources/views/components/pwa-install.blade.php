<div x-data="pwaInstall()" x-show="canInstall || showIosHint" x-cloak class="rounded-2xl border border-[#D8E7F7] bg-[#F7FAFF] p-4">
    <template x-if="canInstall">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('images/icons/icon-192.png') }}" alt="CSBI" class="h-10 w-10 shrink-0 rounded-xl border border-[#E5ECF6] bg-white p-1">
                <div class="min-w-0">
                    <p class="text-sm font-bold text-[#1B2559]">{{ __('ui.pwa_install_title') }}</p>
                    <p class="text-xs text-slate-600">{{ __('ui.pwa_install_desc') }}</p>
                </div>
            </div>
            <button
                type="button"
                @click="install()"
                :disabled="installing"
                class="min-h-10 shrink-0 rounded-xl bg-[#1860C3] px-4 text-xs font-semibold text-white transition duration-150 hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-[#1860C3]/40 motion-safe:active:scale-95 disabled:opacity-50"
            >
                {{ __('ui.pwa_install_action') }}
            </button>
        </div>
    </template>

    <template x-if="!canInstall && showIosHint">
        <div class="flex items-start justify-between gap-3">
            <div class="flex min-w-0 items-start gap-3">
                <img src="{{ asset('images/icons/icon-192.png') }}" alt="CSBI" class="mt-0.5 h-10 w-10 shrink-0 rounded-xl border border-[#E5ECF6] bg-white p-1">
                <div class="min-w-0">
                    <p class="text-sm font-bold text-[#1B2559]">{{ __('ui.pwa_ios_title') }}</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-600">{{ __('ui.pwa_ios_steps') }}</p>
                </div>
            </div>
            <button
                type="button"
                @click="dismissIos()"
                class="shrink-0 rounded-lg px-2 py-1 text-xs font-medium text-slate-500 transition hover:bg-white hover:text-navy-900"
                aria-label="{{ __('ui.close') }}"
            >
                ✕
            </button>
        </div>
    </template>
</div>
