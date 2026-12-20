@props([
    'name',
    'id' => null,
    'placeholder' => 'Pilih...',
    'options' => [],
    'value' => '',
    'searchable' => null,
    'disabledExpr' => null,
    'optionsExpr' => null,
    'modelExpr' => null,
    'hasError' => false,
    'bgClass' => 'bg-white',
])

@php
    $inputId = $id ?? $name;
    $jsValExpr = $modelExpr ?: 'this.localValue';
    $tplValExpr = $modelExpr ?: 'localValue';
    $optsExpr = $optionsExpr ?: 'this.staticOptions';
    $isSearchable = $searchable ?? (count($options) > 6);
@endphp

<div
    {{ $attributes->merge(['class' => 'relative w-full']) }}
    x-data="{
        open: false,
        above: false,
        search: '',
        localValue: @js((string) $value),
        staticOptions: @js(array_values($options)),
        get allOptions() {
            return {{ $optsExpr }} || [];
        },
        get filteredOptions() {
            if (!this.search.trim()) return this.allOptions;
            const q = this.search.toLowerCase();
            return this.allOptions.filter(o => String(o.label).toLowerCase().includes(q));
        },
        get selectedLabel() {
            const val = String({{ $jsValExpr }} ?? '');
            const found = this.allOptions.find(o => String(o.value) === val);
            return found ? found.label : @js($placeholder);
        },
        get hasSelection() {
            const val = String({{ $jsValExpr }} ?? '');
            return this.allOptions.some(o => String(o.value) === val && val !== '');
        },
        pick(opt) {
            {{ $jsValExpr }} = String(opt.value);
            this.open = false;
            this.search = '';
            this.$nextTick(() => {
                this.$dispatch('custom-select-changed', { name: @js($name), value: String(opt.value) });
            });
        }
    }"
    @click.outside="open = false; search = ''"
    @keydown.escape.window="open = false; search = ''"
>
    <input type="hidden" id="{{ $inputId }}" name="{{ $name }}" :value="{{ $tplValExpr }}">

    <button
        type="button"
        id="{{ $inputId }}-trigger"
        @click="
            const rect = $el.getBoundingClientRect();
            const below = window.innerHeight - rect.bottom;
            above = below < Math.min(300, allOptions.length * 42 + 28) && rect.top > below;
            open = !open;
            search = '';
        "
        :disabled="{{ $disabledExpr ?: 'false' }}"
        class="flex h-[44px] w-full items-center justify-between gap-2 rounded-xl border px-3.5 text-left text-[14px] transition duration-150 focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30 disabled:cursor-not-allowed disabled:opacity-45 {{ $bgClass }} {{ $hasError ? 'border-danger' : 'border-[#E5ECF6]' }}"
        :class="open ? 'border-[#1860C3] bg-white ring-2 ring-[#71A9DB]/30' : 'hover:border-[#71A9DB]'"
        aria-haspopup="listbox"
        :aria-expanded="open.toString()"
    >
        <span
            class="truncate"
            :class="hasSelection ? 'font-medium text-gray-900' : 'text-gray-400'"
            x-text="selectedLabel"
        ></span>
        <svg
            class="h-4 w-4 shrink-0 text-gray-400 transition-transform duration-150"
            :class="open ? 'rotate-180 text-[#1860C3]' : ''"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="2"
        >
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
        </svg>
    </button>

    {{-- Dropdown panel --}}
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-1"
        class="absolute left-0 right-0 z-50 mt-1.5 overflow-hidden rounded-2xl border border-[#E5ECF6] bg-white p-1.5 shadow-lg"
        :class="{ 'bottom-full mb-1.5': above }"
        role="listbox"
    >
        @if ($isSearchable)
            <div class="mb-1.5 px-1 pt-0.5">
                <input
                    type="text"
                    x-model="search"
                    @click.stop
                    placeholder="Cari..."
                    class="h-9 w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-3 text-[13px] text-gray-900 placeholder:text-gray-400 focus:border-[#1860C3] focus:bg-white focus:outline-none"
                >
            </div>
        @endif

        <div class="max-h-60 space-y-0.5 overflow-y-auto" style="max-height: min(15rem, 38dvh)">
            <template x-for="opt in filteredOptions" :key="String(opt.value) + '-' + opt.label">
                <button
                    type="button"
                    role="option" :aria-selected="String({{ $tplValExpr }}) === String(opt.value)"
                    @click="pick(opt)"
                    class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-[13px] transition duration-100"
                    :class="String({{ $tplValExpr }} ?? '') === String(opt.value)
                        ? 'bg-[#EEF5FC] font-semibold text-[#1860C3]'
                        : 'text-gray-700 hover:bg-[#F7F9FC] hover:text-navy-900'"
                >
                    <span class="truncate" x-text="opt.label"></span>
                    <svg
                        x-show="String({{ $tplValExpr }} ?? '') === String(opt.value)"
                        class="h-4 w-4 shrink-0 text-[#1860C3]"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2.2"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                    </svg>
                </button>
            </template>

            <div
                x-show="filteredOptions.length === 0"
                class="px-3 py-3 text-center text-[12px] text-gray-400"
            >
                Tidak ditemukan
            </div>
        </div>
    </div>
</div>
