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
    <div class="my-5 grid grid-cols-3 gap-2 text-center text-sm font-medium sm:gap-4">
        <div class="rounded-xl bg-slate-100 py-3 text-slate-700">
            <strong class="block text-2xl">{{ $students->total() - $opened }}</strong>Belum buka
        </div>
        <div class="rounded-xl bg-blue-50 py-3 text-blue-800">
            <strong class="block text-2xl">{{ $opened - $finished }}</strong>Sedang belajar
        </div>
        <div class="rounded-xl bg-teal-50 py-3 text-teal-800" aria-label="{{ $finished }} menandai selesai">
            <strong class="block text-2xl">{{ $finished }}</strong>Selesai
        </div>
    </div>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-base font-semibold">Daftar siswa ({{ $students->total() }})</h3>
        @if($finished)
            <p class="text-sm text-slate-700">Rata-rata selesai dalam <strong class="text-blue-700">{{ \App\Models\MaterialProgress::duration((int) round($average)) }}</strong></p>
        @endif
    </div>
    <div id="material-progress-list" data-paged-list aria-live="polite">
        <div class="study-row study-heading rounded-xl bg-slate-50 text-sm font-semibold text-slate-700" aria-hidden="true">
            <span>Nama siswa</span><span>Halaman PDF</span><span>Waktu aktif</span><span>Durasi sampai selesai</span>
        </div>
        @forelse($students as $student)
            @php
                $record = $records->get($student->id);
                $files = $record?->visits->toBase()->groupBy('file_id')->only(array_keys($lesson->files ?? [])) ?? collect();
            @endphp
            @if(!$record)
                <div class="study-row study-empty border-b border-slate-100">
                    @include('admin.materi.reader')
                </div>
            @else
                <details class="reading-details border-b border-slate-100">
                    <summary class="study-row cursor-pointer list-none rounded-xl transition-colors hover:bg-blue-50/60 focus-visible:outline-blue-600">
                        @include('admin.materi.reader')
                        <span class="study-pages space-y-3 text-sm">
                            @forelse($files as $key => $visits)
                                @php
                                    $pages = $visits->first()->pages;
                                    $percent = floor(100 * $visits->count() / $pages);
                                    $lastPage = $key === $record->file_id ? $record->page : $visits->sortByDesc('updated_at')->first()->page;
                                @endphp
                                <span class="block">
                                    @if($files->count() > 1)<span class="block font-medium">{{ $lesson->files[$key]['name'] }}</span>@endif
                                    <span class="flex flex-wrap justify-between gap-x-2">
                                        <span>{{ $visits->count() }}/{{ $pages }} halaman dibuka</span>
                                        <strong class="text-blue-700">{{ $percent }}%</strong>
                                    </span>
                                    <span class="my-1.5 block h-2 overflow-hidden rounded-full bg-slate-100">
                                        <span class="block h-full rounded-full bg-blue-600" style="width:{{ $percent }}%"></span>
                                    </span>
                                    <span class="text-slate-600">Terakhir di halaman {{ $lastPage }}</span>
                                </span>
                            @empty
                                <span class="text-slate-600">{{ collect($lesson->files)->contains('type', 'application/pdf') ? 'PDF belum dibuka' : 'Tanpa PDF' }}</span>
                            @endforelse
                        </span>
                        <span>
                            <span class="study-label">Waktu aktif</span>
                            @if($record->active_seconds === null)
                                <span class="text-sm text-slate-600">Belum tercatat</span>
                            @else
                                <strong>{{ $record->duration($record->active_seconds) }}</strong>
                            @endif
                        </span>
                        <span>
                            <span class="study-label">Durasi sampai selesai</span>
                            @if($record->completed_at)
                                <strong class="text-teal-700">{{ $record->duration($record->elapsedSeconds()) }}</strong>
                            @else
                                <span class="text-sm text-slate-600">Belum selesai</span>
                            @endif
                        </span>
                        <span class="study-toggle text-blue-700"><span class="sr-only">Riwayat belajar</span><x-admin-icon name="down" class="transition-transform"/></span>
                    </summary>
                    <div class="mb-4 space-y-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-700">
                        <dl class="grid gap-3 sm:grid-cols-3">
                            @foreach(['Pertama dibuka' => $record->created_at, 'Terakhir dibuka ('.$record->opens.'×)' => $record->last_opened_at, 'Selesai' => $record->completed_at] as $label => $time)
                                @if($time)
                                    <div><dt>{{ $label }}</dt><dd class="font-semibold text-slate-900">{{ $time->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H.i') }} WIB</dd></div>
                                @endif
                            @endforeach
                        </dl>
                        @if($lesson->quiz && ($result = $record->quiz_result) && $result['version'] === $lesson->quizVersion())
                            <h4 class="font-semibold">Kuis materi @if($result['total']) · {{ $result['correct'] }}/{{ $result['total'] }} benar @endif</h4>
                            @foreach($result['essays'] as $number => $answer)
                                <p class="font-medium">Esai {{ $number + 1 }} · {{ $lesson->quiz[$number]['parts'][0]['text'] }}</p>
                                @if($image = $lesson->quiz[$number]['parts'][0]['image'])<img class="max-h-40" src="{{ $image }}" alt="Soal esai">@endif
                                <p class="whitespace-pre-wrap">{{ $answer }}</p>
                            @endforeach
                        @endif
                        @foreach($files as $key => $visits)
                            <div>
                                <p class="font-semibold">{{ $lesson->files[$key]['name'] }}</p>
                                <p>Halaman yang dibuka · {{ $visits->pluck('page')->sort()->join(', ') }}</p>
                                <div class="mt-2 flex flex-wrap gap-3">
                                    @foreach([25,50,75,100] as $step)
                                        @php($reached = 100 * $visits->count() >= $step * $visits->first()->pages)
                                        <span class="{{ $reached ? 'font-semibold text-teal-700' : 'text-slate-600' }}">{{ $reached ? '✓ ' : '' }}{{ $step }}%</span>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        @empty
            <p class="py-3 text-slate-600">Belum ada siswa di kelas ini.</p>
        @endforelse
        <x-admin-pagination :pages="$students->fragment('progres-materi')"/>
    </div>
    <details class="reading-details mt-3 text-sm">
        <summary class="inline-flex cursor-pointer list-none items-center gap-2 font-medium text-blue-700">Bagaimana waktu dihitung? <x-admin-icon name="down" class="h-4 w-4 transition-transform"/></summary>
        <p class="mt-2 text-slate-700">Estimasi waktu aktif berhenti saat siswa meninggalkan tab atau tidak berinteraksi selama 90 detik. Durasi sampai selesai dihitung sejak materi pertama kali dibuka, termasuk jeda.</p>
    </details>
</section>
