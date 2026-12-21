@props(['name', 'value', 'label', 'max', 'birthday' => false, 'markedDates' => [], 'placeholder' => null])
@php
    $emptyLabel = $placeholder ?? ($birthday ? 'Pilih tanggal lahir' : 'Pilih tanggal');
    $today = now('Asia/Jakarta')->toDateString();
    if (!is_string($value) || !preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/', $value) || $value > $max || !checkdate((int) substr($value, 5, 2), (int) substr($value, 8), (int) substr($value, 0, 4))) {
        $value = '';
    }
@endphp
<div class="admin-calendar" x-data="calendar(@js($value), @js($today), @js($max), @js($birthday), @js($markedDates), @js($emptyLabel))"
     @click.outside="open = false" @keydown.escape.stop="close()"
     @focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) open = false">
    <input type="hidden" name="{{ $name }}" value="{{ $value }}" :value="value">
    <button type="button" id="{{ $name }}-trigger" class="calendar-trigger" x-ref="trigger" @click="toggle()" :aria-expanded="open"
            aria-haspopup="dialog" :aria-label="'{{ $label }}, ' + displayValue">
        <x-admin-icon name="calendar" class="h-4 w-4"/>
        <span x-text="displayValue" :class="{ 'text-slate-500': !value }"></span>
        <x-admin-icon name="down" class="h-4 w-4" ::class="{ 'rotate-180': open }"/>
    </button>
    <div class="calendar-panel" :class="{ 'opens-up': above }" x-cloak x-show="open" x-transition.opacity.duration.150ms x-ref="panel" role="dialog" aria-label="{{ $label }}">
        <div class="mb-3 flex items-center justify-between">
            <button type="button" class="calendar-step" @click="move(-1)" :disabled="!canMove(-1)" :aria-label="years ? '20 tahun sebelumnya' : months ? 'Tahun sebelumnya' : 'Bulan sebelumnya'">
                <x-admin-icon name="next" class="h-4 w-4 rotate-180"/>
            </button>
            <button type="button" class="flex items-center gap-1 p-1 font-semibold" @click="changeView()" :disabled="years" aria-live="polite">
                <span x-text="title"></span><x-admin-icon name="down" class="h-4 w-4" x-show="!years"/>
            </button>
            <button type="button" class="calendar-step" @click="move(1)" :disabled="!canMove(1)" :aria-label="years ? '20 tahun berikutnya' : months ? 'Tahun berikutnya' : 'Bulan berikutnya'">
                <x-admin-icon name="next" class="h-4 w-4"/>
            </button>
        </div>
        <div class="calendar-grid mb-2 text-xs font-medium text-slate-500" x-show="!months && !years">
            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dayLabel)
                <span>{{ $dayLabel }}</span>
            @endforeach
        </div>
        <div class="calendar-grid" :class="{ 'month-grid': months, 'year-grid': years }" @keydown="navigate($event)">
            <template x-for="cell in cells" :key="cell.id">
                <button type="button" :style="{gridColumnStart: cell.column}" :aria-label="cell.full"
                        :aria-pressed="cell.selected" :aria-current="cell.current ? (months ? 'true' : 'date') : null"
                        :tabindex="cell.focused ? 0 : -1" :disabled="cell.disabled"
                        :class="{ 'has-attendance': cell.marked }" x-text="cell.label" @click="select(cell.id)"></button>
            </template>
        </div>
        @if($markedDates !== [])
            <p class="calendar-attendance-legend" x-show="!months && !years"><span aria-hidden="true"></span>Ada absensi</p>
        @endif
        <div class="mt-3 flex justify-between border-t border-slate-100 pt-3 text-[13px] font-semibold">
            <button type="button" class="p-1 text-slate-500" @click="close()">Tutup</button>
            @if ($birthday)
                <button type="button" class="p-1 text-blue-700" @click="years = true; focusCell()" x-show="!years">Pilih tahun</button>
                <span class="p-1 text-slate-500" x-show="years">Pilih tahun lahir</span>
            @else
                <button type="button" class="p-1 text-blue-700" @click="years = months = false; select(today)">Hari ini</button>
            @endif
        </div>
    </div>
</div>
