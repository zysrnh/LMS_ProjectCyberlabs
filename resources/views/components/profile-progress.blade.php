@props(['summary'])
@php
    $missing = $summary['missing'];
    $percent = round($summary['filled'] * 100 / $summary['total']);
@endphp
<span class="flex items-center justify-between gap-2 text-sm font-semibold text-navy-900">
    <span>{{ $missing ? 'Kelengkapan profil' : 'Profil kamu sudah lengkap!' }}</span>
    <span class="shrink-0 tabular-nums {{ $missing ? 'text-[#1860C3]' : 'text-teal-700' }}">{{ $summary['filled'] }}/{{ $summary['total'] }}</span>
</span>
<span role="progressbar" aria-label="Kelengkapan profil" aria-valuemin="0" aria-valuenow="{{ $summary['filled'] }}" aria-valuemax="{{ $summary['total'] }}"
      class="mt-2 block h-2 overflow-hidden rounded-full bg-blue-100">
    <span class="block h-full rounded-full {{ $missing ? 'bg-[#1860C3]' : 'bg-teal-500' }} motion-safe:transition-all motion-safe:duration-500"
          style="width: {{ $percent }}%"></span>
</span>
@if ($missing)
    <span class="mt-2 flex items-center justify-between gap-1 text-xs text-slate-600">
        <span>Belum diisi · {{ implode(', ', $missing) }}</span>
    </span>
@endif
