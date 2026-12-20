<x-admin-layout>
    <x-slot:title>Materi</x-slot:title>
    <div class="lesson-space">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">Materi pembelajaran</h1>
                <p class="mt-1 text-sm text-slate-500">Telusuri bab dan subbab sesuai kelas dan mata pelajaran.</p>
            </div>
            @if(!auth()->user()->isPengawas() && $groups->isNotEmpty())
                <a class="lesson-btn primary" href="{{ route('admin.materi.create', request()->only('paket_id','kelas_id','mata_pelajaran_id')) }}">
                    <span class="text-xl leading-none" aria-hidden="true">+</span> Tambah materi
                </a>
            @endif
        </div>
        <form class="lesson-card mb-5 space-y-4">
            @include('admin.materi.fields')
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative w-full sm:min-w-48 sm:flex-1">
                    <x-admin-icon name="search" class="absolute left-3 top-3 text-slate-400"/>
                    <input name="q" value="{{ request('q') }}" maxlength="150" class="lesson-input !pl-10" placeholder="Cari judul, bab, atau subbab" aria-label="Cari materi">
                </div>
                <x-custom-select name="status" class="sm:!w-44" :value="request('status')" placeholder="Semua status"
                    :options="[['value'=>'draft','label'=>'Draf'],['value'=>'published','label'=>'Terbit']]"/>
                <button class="lesson-btn">Terapkan</button>
                <a href="{{ route('admin.materi.index') }}" class="px-2 text-slate-500 transition hover:text-blue-700">Atur ulang</a>
            </div>
        </form>
        <div id="material-list" data-paged-list aria-live="polite">
            @forelse($items->getCollection()->groupBy(fn ($row) => json_encode([$row->kelas_id,$row->mata_pelajaran_id,$row->chapter])) as $rows)
                @php($head = $rows->first())
                <section class="lesson-card mb-4 break-words">
                    <p class="font-medium text-blue-700">{{ $head->kelas->paket->nama }} · {{ $head->kelas->nama }} · {{ $head->subject->nama }}</p>
                    <h2 class="mt-1 text-lg font-semibold">{{ $head->chapter }}</h2>
                    @foreach($rows->groupBy('subchapter') as $sub => $entries)
                        @if(filled($sub))<h3 class="my-3 font-semibold text-slate-600">{{ $sub }}</h3>@endif
                        @foreach($entries as $row)
                            <a href="{{ route('admin.materi.show',$row) }}" class="activity-row group mt-2 flex items-center gap-3 rounded-xl border border-blue-100 p-3 transition hover:border-blue-300 hover:bg-blue-50">
                                @if($row->cover)
                                    <img class="h-16 w-12 shrink-0 rounded-md object-cover" loading="lazy" alt="" src="{{ route('admin.materi.file',[$row,'cover']) }}">
                                @else
                                    <x-admin-icon name="paket" class="hidden text-blue-600 sm:block"/>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <strong class="text-base font-semibold">{{ $row->title }}</strong>
                                    <p class="text-xs text-slate-500">{{ implode(' · ',array_filter([$row->body !== null ? 'Teks' : null,$row->youtube_id ? 'YouTube' : null,$row->files ? count($row->files).' file' : null])) }}</p>
                                </div>
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $row->published_at ? 'bg-teal-50 text-teal-700' : 'bg-amber-50 text-amber-800' }}">{{ $row->published_at ? 'Terbit' : 'Draf' }}</span>
                                <x-admin-icon name="next" class="h-4 w-4 text-blue-500 transition group-hover:translate-x-1"/>
                            </a>
                        @endforeach
                    @endforeach
                </section>
            @empty
                <div class="lesson-card text-center !py-12">
                    <x-admin-icon name="paket" class="mx-auto mb-4 h-16 w-16 rounded-2xl bg-blue-50 p-4 text-blue-600"/>
                    <h2 class="text-lg font-semibold">{{ request()->hasAny(['q','paket_id','status']) ? 'Tidak ada materi yang cocok' : 'Belum ada materi' }}</h2>
                    <p class="mt-1 text-slate-500">{{ request()->hasAny(['q','paket_id','status']) ? 'Coba kata kunci lain atau atur ulang filter.' : 'Materi akan tampil di sini sesuai paket dan kelasnya.' }}</p>
                </div>
            @endforelse
            <x-admin-pagination :pages="$items"/>
        </div>
    </div>
</x-admin-layout>
