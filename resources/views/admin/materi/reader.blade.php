<span class="flex min-w-0 items-center gap-3">
    <span aria-hidden="true" class="relative grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-full bg-blue-50 font-semibold text-blue-700">
        {{ mb_strtoupper(mb_substr(trim($student->name), 0, 1)) }}
        @if(filled($student->registration?->profile['photo_path'] ?? null))
            <img src="{{ route('admin.siswa.photo', $student) }}" alt="" loading="lazy" width="40" height="40"
                 class="absolute inset-0 h-full w-full object-cover" onerror="this.remove()">
        @endif
    </span>
    <span class="min-w-0">
        <strong class="block">{{ $student->name }}</strong>
        <span class="text-sm font-medium {{ !$record ? 'text-slate-600' : ($record->completed_at ? 'text-teal-700' : 'text-blue-700') }}">
            {{ !$record ? 'Belum dibuka' : ($record->completed_at ? 'Selesai' : 'Sedang belajar') }}
        </span>
    </span>
</span>
