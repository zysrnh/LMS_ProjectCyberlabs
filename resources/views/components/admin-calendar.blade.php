@props(['name', 'value', 'label', 'max'])
@php($today = now('Asia/Jakarta')->toDateString())
<div class="admin-calendar" x-data="calendar(@js($value), @js($today), @js($max))"
     @click.outside="open = false" @keydown.escape.stop="close()"
     @focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) open = false">
    <input type="hidden" name="{{ $name }}" value="{{ $value }}" :value="value">
    <button type="button" class="calendar-trigger" x-ref="trigger" @click="toggle()" :aria-expanded="open"
            aria-haspopup="dialog" aria-label="{{ $label }}, {{ $value }}">
        <x-admin-icon name="calendar" class="h-4 w-4"/>
        {{ \Carbon\CarbonImmutable::parse($value)->locale('id')->translatedFormat('j M Y') }}
        <x-admin-icon name="down" class="h-4 w-4" ::class="{ 'rotate-180': open }"/>
    </button>
    <div class="calendar-panel" x-cloak x-show="open" x-ref="panel" role="dialog" aria-label="{{ $label }}">
        <div class="mb-3 flex items-center justify-between">
            <button type="button" class="calendar-step" @click="move(-1)" :disabled="!canMove(-1)" :aria-label="months ? 'Tahun sebelumnya' : 'Bulan sebelumnya'">
                <x-admin-icon name="next" class="h-4 w-4 rotate-180"/>
            </button>
            <button type="button" class="flex items-center gap-1 p-1 font-semibold" @click="months = !months" aria-live="polite">
                <span x-text="title"></span><x-admin-icon name="down" class="h-4 w-4" ::class="{ 'rotate-180': months }"/>
            </button>
            <button type="button" class="calendar-step" @click="move(1)" :disabled="!canMove(1)" :aria-label="months ? 'Tahun berikutnya' : 'Bulan berikutnya'">
                <x-admin-icon name="next" class="h-4 w-4"/>
            </button>
        </div>
        <div class="calendar-grid mb-2 text-xs font-medium text-slate-500" x-show="!months">
            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dayLabel)
                <span>{{ $dayLabel }}</span>
            @endforeach
        </div>
        <div class="calendar-grid" :class="{ 'month-grid': months }" @keydown="navigate($event)">
            <template x-for="cell in cells" :key="cell.id">
                <button type="button" :style="{gridColumnStart: cell.column}" :aria-label="cell.full"
                        :aria-pressed="cell.selected" :aria-current="cell.current ? (months ? 'true' : 'date') : null"
                        :tabindex="cell.focused ? 0 : -1" :disabled="cell.disabled" x-text="cell.label" @click="select(cell.id)"></button>
            </template>
        </div>
        <div class="mt-3 flex justify-between border-t border-slate-100 pt-3 text-[13px] font-semibold">
            <button type="button" class="p-1 text-slate-500" @click="close()">Tutup</button>
            <button type="button" class="p-1 text-blue-700" @click="months = false; select(today)" :disabled="today > maximum">Hari ini</button>
        </div>
    </div>
</div>
