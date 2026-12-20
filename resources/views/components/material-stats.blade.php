@props(['stats'])
<div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
    @foreach($stats as [$name, $value, $icon, $color])
        <div class="flex min-w-0 items-center gap-2.5 rounded-2xl border border-[#dfeafa] bg-white p-3 sm:gap-4 sm:p-4">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl sm:h-11 sm:w-11 {{ $color }}"><x-admin-icon :name="$icon"/></span>
            <div>
                <p class="text-xs font-medium text-slate-600 sm:text-sm">{{ $name }}</p>
                <strong class="text-xl tabular-nums sm:text-2xl">{{ number_format($value, 0, ',', '.') }}</strong>
            </div>
        </div>
    @endforeach
</div>
