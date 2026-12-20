<section class="lesson-card lesson-space" id="progres-materi">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-bold">Progres materi</h2>
        @isset($materials)
            <form x-data class="w-full sm:max-w-sm" action="{{ route('admin.dashboard') }}#progres-materi" @custom-select-changed="$nextTick(() => $el.requestSubmit())">
                <x-custom-select name="materi" :value="$lesson->id" :options="$materials->map(fn ($m) => ['value'=>$m->id, 'label'=>$m->kelas->nama.' · '.$m->subject->nama.' · '.$m->title])->all()"/>
            </form>
        @endisset
    </div>
    <p class="break-words text-sm text-slate-600">{{ $lesson->kelas->paket->nama }} · {{ $lesson->kelas->nama }} · {{ $lesson->subject->nama }} · {{ $lesson->chapter }} {{ $lesson->subchapter }}
        <a class="font-semibold text-blue-700 hover:underline" href="{{ route('admin.materi.show',$lesson) }}">{{ $lesson->title }}</a>
    </p>
    <div class="my-3 flex flex-wrap gap-2 text-xs font-semibold">
        <span class="rounded-full bg-blue-50 px-3 py-1.5 text-blue-700">{{ $opened }}/{{ $students->total() }} sudah membuka</span>
        <span class="rounded-full bg-slate-100 px-3 py-1.5 text-slate-600">{{ $students->total()-$opened }} belum membuka</span>
        <span class="rounded-full bg-teal-50 px-3 py-1.5 text-teal-700">{{ $finished }} menandai selesai</span>
    </div>
    <div id="material-progress-list" data-paged-list aria-live="polite">
        @forelse($students as $student)
            @php $record = $records->get($student->id); @endphp
            <div class="activity-row flex-wrap border-t border-slate-100">
                <div class="min-w-0 flex-1 break-words">
                    <strong>{{ $student->name }}</strong>
                    @if($record)
                        <p class="text-xs text-slate-500">{{ $record->opens }}× dibuka · Terakhir {{ $record->last_opened_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H.i') }} WIB</p>
                    @endif
                </div>
                <span class="text-xs font-semibold {{ $record?->completed_at ? 'text-teal-700' : ($record ? 'text-blue-700' : 'text-slate-500') }}">{{ $record?->completed_at ? 'Ditandai selesai oleh siswa' : ($record ? 'Sudah dibuka' : 'Belum dibuka') }}</span>
                @foreach($record?->visits->groupBy('file_id') ?? [] as $key => $visits)
                    @continue(!isset($lesson->files[$key]))
                    @php
                        $pages = $visits->first()->pages;
                        $percent = floor(100*$visits->count()/$pages);
                        $lastPage = $key === $record->file_id ? $record->page : $visits->sortByDesc('updated_at')->first()->page;
                    @endphp
                    <details class="w-full break-words text-xs text-slate-600">
                        <summary class="cursor-pointer leading-6">{{ $lesson->files[$key]['name'] }} · Terakhir halaman {{ $lastPage }} · {{ $visits->count() }}/{{ $pages }} halaman dibuka <strong class="text-blue-700">{{ $percent }}%</strong></summary>
                        <p class="my-2">Halaman yang dibuka · {{ $visits->pluck('page')->sort()->join(', ') }}</p>
                        <div class="flex gap-3">
                            @foreach([25,50,75,100] as $step)
                                <span class="{{ $percent >= $step ? 'font-semibold text-teal-700' : 'text-slate-400' }}">{{ $percent >= $step ? '✓ ' : '' }}{{ $step }}%</span>
                            @endforeach
                        </div>
                    </details>
                @endforeach
            </div>
        @empty
            <p class="py-3 text-slate-500">Belum ada siswa di kelas ini.</p>
        @endforelse
        <x-admin-pagination :pages="$students->fragment('progres-materi')"/>
    </div>
</section>
