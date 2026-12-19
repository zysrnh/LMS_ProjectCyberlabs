<div class="mt-3 divide-y divide-slate-100">
    @forelse ($activity as $item)
        <a class="activity-row" href="{{ route('admin.hasil.show', $item) }}">
            <span class="min-w-0">
                <strong class="block truncate">{{ $item->user->name }}</strong>
                <span class="block truncate text-xs text-slate-500">{{ $item->ujian->mataPelajaran->nama }} · {{ $item->ujian->kelas->nama }}</span>
            </span>
            <span class="hidden text-xs text-slate-500 md:block">{{ $item->submitted_at->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j M, H.i') }} WIB</span>
            @php($graded = $item->status === 'selesai')
            <span @class(['grade-icon', 'graded' => $graded]) title="{{ $graded ? 'Dinilai' : 'Menunggu penilaian' }}">
                <x-admin-icon :name="$graded ? 'checked' : 'clock'" class="h-[18px] w-[18px]"/>
                <span class="sr-only">{{ $graded ? 'Dinilai' : 'Menunggu penilaian' }}</span>
            </span>
            <x-admin-icon name="next" class="h-4 w-4 text-slate-400"/>
        </a>
    @empty
        <p class="py-8 text-center text-sm text-slate-500">{{ $search !== '' ? 'Tidak ada hasil yang cocok.' : 'Belum ada pengumpulan di daftar ini.' }}</p>
    @endforelse
</div>
<x-admin-pagination :pages="$activity->fragment('aktivitas')"/>
