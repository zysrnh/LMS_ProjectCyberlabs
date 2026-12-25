@php
    $isTasks = $isAssignments ?? false;
    $indexRoute = $isTasks ? 'admin.penugasan.index' : 'admin.materi.index';
    $createParams = request()->only('paket_id', 'kelas_id', 'mata_pelajaran_id');
    if ($isTasks) {
        $createParams['type'] = 'lkpd';
    }
@endphp
<x-admin-layout>
    <x-slot:title>{{ $isTasks ? __('ui.assignments') : __('ui.materials') }}</x-slot:title>
    <div class="lesson-space material-catalog">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">{{ $isTasks ? 'Penugasan siswa' : 'Materi pembelajaran' }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $isTasks ? 'Kelola tugas, tenggat pengumpulan, dan penilaian jawaban siswa per kelas.' : 'Telusuri bab dan subbab sesuai kelas dan mata pelajaran.' }}
                </p>
            </div>
            @if(!auth()->user()->isPengawas() && $groups->isNotEmpty())
                <a class="lesson-btn primary" href="{{ route('admin.materi.create', $createParams) }}">
                    <span class="text-xl leading-none" aria-hidden="true">+</span> {{ $isTasks ? 'Tambah tugas' : 'Tambah materi' }}
                </a>
            @endif
        </div>
        @if ($isTasks)
            <x-material-stats :stats="[
                ['Total tugas', $items->total(), 'tugas', 'bg-blue-50 text-blue-700'],
                ['Draf', $drafts, 'materi', 'bg-amber-50 text-amber-700'],
                ['Pengumpulan masuk', $submissions->total ?? 0, 'siswa', 'bg-violet-50 text-violet-700'],
                ['Sudah dinilai', $submissions->graded ?? 0, 'checked', 'bg-teal-50 text-teal-700'],
            ]"/>
        @else
            <x-material-stats :stats="[
                ['Total materi', $items->total(), 'paket', 'bg-blue-50 text-blue-700'],
                ['Draf', $drafts, 'materi', 'bg-amber-50 text-amber-700'],
                ['Siswa yang membuka', $progress->readers, 'siswa', 'bg-violet-50 text-violet-700'],
                ['Total penyelesaian', $progress->finished, 'checked', 'bg-teal-50 text-teal-700'],
            ]"/>
        @endif
        <details class="catalog-filters mb-4" @if(request()->hasAny(['q','paket_id','kelas_id','mata_pelajaran_id','status'])) open @endif>
        <summary class="filter-toggle cursor-pointer font-semibold text-blue-700">
            <svg class="filter-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <path d="m9 18 6-6-6-6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            {{ $isTasks ? 'Filter penugasan' : 'Filter materi' }}
        </summary>
        <form class="lesson-card mt-3 space-y-4" data-material-filter method="get" action="{{ route($indexRoute) }}">
            @include('admin.materi.fields')
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative w-full sm:min-w-48 sm:flex-1">
                    <x-admin-icon name="search" class="absolute left-3 top-3 text-slate-400"/>
                    <input name="q" value="{{ request('q') }}" maxlength="150" class="lesson-input !pl-10" placeholder="{{ $isTasks ? 'Cari judul tugas, bab, atau subbab' : 'Cari judul, bab, atau subbab' }}" aria-label="{{ $isTasks ? 'Cari tugas' : 'Cari materi' }}">
                </div>
                <x-custom-select name="status" class="sm:!w-44" :value="request('status')" placeholder="Semua status"
                    :options="[['value'=>'draft','label'=>'Draf'],['value'=>'published','label'=>'Terbit']]"/>
                <a href="{{ route($indexRoute) }}" class="px-2 text-slate-500 transition hover:text-blue-700">Atur ulang</a>
            </div>
            <p data-filter-status role="status" class="text-sm text-slate-500"></p>
        </form>
        </details>
        <div id="material-list" data-paged-list aria-live="polite">
            @forelse($items->getCollection()->groupBy(fn ($row) => $row->kelas_id.'-'.$row->mata_pelajaran_id) as $rows)
                @php($head = $rows->first())
                <section class="mb-6 break-words">
                    <h2 class="mb-3 flex flex-wrap items-center gap-2 text-lg font-bold">
                        <x-admin-icon :name="$isTasks ? 'tugas' : 'paket'" class="text-blue-600"/>{{ $head->subject->nama }}
                        <span class="text-sm font-medium text-slate-500">{{ $head->kelas->paket->nama }} · {{ $head->kelas->nama }}</span>
                    </h2>
                    <div class="book-shelf">
                        @foreach($rows as $row)
                            <a href="{{ route('admin.materi.show',$row) }}" class="book-card group">
                                <x-material-card :row="$row" :admin="true"/>
                            </a>
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="lesson-card text-center !py-12">
                    <x-admin-icon :name="$isTasks ? 'tugas' : 'paket'" class="mx-auto mb-4 h-16 w-16 rounded-2xl bg-blue-50 p-4 text-blue-600"/>
                    <h2 class="text-lg font-semibold">
                        @if(request()->hasAny(['q','paket_id','status']))
                            {{ $isTasks ? 'Tidak ada tugas yang cocok' : 'Tidak ada materi yang cocok' }}
                        @else
                            {{ $isTasks ? 'Belum ada penugasan' : 'Belum ada materi' }}
                        @endif
                    </h2>
                    <p class="mt-1 text-slate-500">
                        @if(request()->hasAny(['q','paket_id','status']))
                            Coba kata kunci lain atau atur ulang filter.
                        @else
                            {{ $isTasks ? 'Tugas yang dibuat akan tampil di sini sesuai paket dan kelasnya.' : 'Materi akan tampil di sini sesuai paket dan kelasnya.' }}
                        @endif
                    </p>
                </div>
            @endforelse
            <x-admin-pagination :pages="$items"/>
        </div>
    </div>
</x-admin-layout>
