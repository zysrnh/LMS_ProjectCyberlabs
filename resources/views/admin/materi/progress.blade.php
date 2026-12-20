<section class="lesson-card lesson-space" id="progres-materi">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-bold">Progres materi</h2>
        @isset($materials)
            <form x-data class="w-full sm:max-w-sm" action="{{ route('admin.dashboard') }}#progres-materi" @custom-select-changed="$nextTick(() => $el.requestSubmit())">
                <x-custom-select name="materi" :value="$lesson->id" :options="$materials->map(fn ($m) => ['value'=>$m->id, 'label'=>$m->kelas->nama.' · '.$m->subject->nama.' · '.$m->title])->all()"/>
            </form>
        @endisset
    </div>
    @isset($materials)
    <p class="break-words text-sm text-slate-600">{{ $lesson->kelas->paket->nama }} · {{ $lesson->kelas->nama }} · {{ $lesson->subject->nama }} · {{ $lesson->chapter }} {{ $lesson->subchapter }}
        <a class="font-semibold text-blue-700 hover:underline" href="{{ route('admin.materi.show',$lesson) }}">{{ $lesson->title }}</a>
    </p>
    @endisset
    <div class="my-4 grid grid-cols-3 gap-2 text-xs font-medium sm:gap-4">
        <div class="rounded-xl bg-blue-50 p-2 text-blue-800 sm:p-4"><span class="mb-1 block text-lg font-bold sm:text-2xl">{{ $opened }}/{{ $students->total() }}</span>Sudah buka</div>
        <div class="rounded-xl bg-slate-100 p-2 text-slate-700 sm:p-4"><span class="mb-1 block text-lg font-bold sm:text-2xl">{{ $students->total()-$opened }}</span>Belum buka</div>
        <div class="rounded-xl bg-teal-50 p-2 text-teal-800 sm:p-4" aria-label="{{ $finished }} menandai selesai"><span class="mb-1 block text-lg font-bold sm:text-2xl">{{ $finished }}</span>Selesai</div>
    </div>
    <div id="material-progress-list" data-paged-list aria-live="polite">
        @forelse($students as $student)
            @php $record = $records->get($student->id); @endphp
            <div class="activity-row flex-wrap border-t border-slate-100">
                <div class="hidden h-10 w-10 shrink-0 place-items-center rounded-full bg-blue-50 font-semibold text-blue-700 sm:grid">{{ mb_strtoupper(mb_substr($student->name,0,1)) }}</div>
                <div class="min-w-0 flex-1 break-words">
                    <strong>{{ $student->name }}</strong>
                    @if($record)
                        <p class="text-xs text-slate-500">{{ $record->opens }}× dibuka · Terakhir {{ $record->last_opened_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H.i') }} WIB</p>
                    @endif
                </div>
                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $record?->completed_at ? 'bg-teal-50 text-teal-700' : ($record ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-500') }}">{{ $record?->completed_at ? 'Selesai' : ($record ? 'Sudah dibuka' : 'Belum dibuka') }}</span>
                @foreach($record?->visits->groupBy('file_id') ?? [] as $key => $visits)
                    @continue(!isset($lesson->files[$key]))
                    @php
                        $pages = $visits->first()->pages;
                        $percent = floor(100*$visits->count()/$pages);
                        $lastPage = $key === $record->file_id ? $record->page : $visits->sortByDesc('updated_at')->first()->page;
                    @endphp
                    <details class="reading-details w-full min-w-0 break-words text-xs text-slate-600">
                        <summary class="cursor-pointer list-none py-2">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span>{{ $visits->count() }}/{{ $pages }} halaman dibuka</span>
                                <span class="text-slate-500">· Terakhir di hal. {{ $lastPage }}</span>
                                <strong class="ml-auto text-blue-700">{{ $percent }}%</strong>
                                <x-admin-icon name="down" class="h-4 w-4 transition-transform"/>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-blue-600" style="width:{{ $percent }}%"></div>
                            </div>
                        </summary>
                        <p class="mt-2 font-semibold">{{ $lesson->files[$key]['name'] }}</p>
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
