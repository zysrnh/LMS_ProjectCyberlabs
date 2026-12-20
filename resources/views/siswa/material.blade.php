<x-siswa-dashboard :siswa="$siswa" title="Materi belajar" :exams-open="$examsOpen">
    <div class="lesson-space space-y-4 break-words" data-unread-pdfs="{{ json_encode($unreadPdfs) }}">
        <a class="inline-flex items-center gap-2 font-semibold text-blue-700 transition hover:-translate-x-1" href="{{ route('student.materials') }}"><x-admin-icon name="next" class="rotate-180"/> Semua materi</a>
        <article id="materi-baca" class="lesson-card material-reading-card space-y-4" @unless($progress->completed_at) data-study-url="{{ route('student.materials.track',$item) }}" @endunless>
            <div class="material-reading-header">
                <div class="reading-cover"><x-material-cover :row="$item"/></div>
                <div class="min-w-0">
                <p class="quiz-eyebrow">{{ $item->subject->nama }} · {{ $item->chapter }} @if($item->subchapter) · {{ $item->subchapter }} @endif</p>
                <h1 class="mt-2 text-2xl font-bold sm:text-3xl">{{ $item->title }}</h1>
                @if($progress->completed_at)
                    <p class="mt-2 text-sm text-teal-700">Selesai dalam {{ $progress->duration($progress->elapsedSeconds()) }} sejak pertama dibuka</p>
                @else
                    <p class="mt-2 text-sm text-slate-600">Baca materi, lalu tandai selesai untuk melanjutkan.</p>
                @endif
                </div>
            </div>
            @if($item->body !== null)<p class="max-w-3xl whitespace-pre-wrap text-base leading-7 text-slate-700">{{ $item->body }}</p>@endif
            @if($item->youtube_id)
                <iframe class="aspect-video w-full max-w-3xl rounded-2xl" title="{{ $item->title }}" src="https://www.youtube-nocookie.com/embed/{{ $item->youtube_id }}" allowfullscreen></iframe>
            @endif
            @foreach($item->files as $key => $file)
                @php($url = route('student.materials.file', [$item,$key]))
                @php($position = $positions->get($key))
                @if($file['type'] === 'application/pdf')
                    <x-pdf-reader :url="$url" :file="$file" :item="$item" :position="$position" :file-id="$key" :completed="(bool) $progress->completed_at"/>
                @elseif(str_starts_with($file['type'],'image/'))
                    <img src="{{ $url }}" alt="{{ $file['name'] }}" class="max-h-96 rounded-xl object-contain">
                @endif
                <a href="{{ $url }}" download class="block font-medium text-blue-700 hover:underline">↓ Unduh {{ $file['name'] }}</a>
                @isset($file['original'])
                    <a href="{{ $url }}?original=1" download class="inline-flex min-h-10 items-center font-medium text-blue-700 hover:underline">↓ Unduh Word asli</a>
                @endisset
            @endforeach
            <form action="{{ route('student.materials.complete',$item) }}" method="post" class="border-t border-blue-100 pt-4">
                @csrf
                @if($progress->completed_at)
                    <p class="flex items-center gap-2 font-semibold text-teal-700"><x-admin-icon name="checked"/> Materi selesai</p>
                    @if($item->quizAvailable($progress) && $item->quiz)
                        <a href="#kuis" class="lesson-btn primary">Kerjakan kuis</a>
                    @endif
                @else
                    <button class="lesson-btn primary" data-complete-material @disabled(! $readingFinished)><x-admin-icon name="checked"/> Tandai selesai</button>
                    <p class="mt-2 text-sm text-slate-600" data-reading-hint @if($readingFinished) hidden @endif>Buka semua halaman PDF untuk menandai materi selesai.</p>
                @endif
            </form>
        </article>
        @if($item->quiz)
            @if($item->quizAvailable($progress))
                @include('siswa.material-quiz')
            @else
                <section id="kuis" class="lesson-card quiz-access-panel">
                    <div class="quiz-lock-icon"><x-admin-icon name="lock"/></div>
                    <div class="min-w-0 flex-1">
                        <p class="quiz-eyebrow">Kuis materi · {{ count($item->quiz) }} soal</p>
                        <h2 class="text-lg font-bold">{{ !$progress->completed_at ? 'Selesaikan materi dulu' : 'Menunggu guru membuka kuis' }}</h2>
                        <p class="text-sm text-slate-600">{{ !$progress->completed_at ? 'Setelah membaca, tekan Tandai selesai. ' : '' }}{{ $item->quiz_access === 'teacher' ? 'Guru akan membuka kuis untuk kelasmu.' : 'Kuis akan tersedia setelah materi selesai.' }}</p>
                    </div>
                    <button class="lesson-btn" disabled><x-admin-icon name="lock"/> Kuis terkunci</button>
                </section>
            @endif
        @endif
    </div>
</x-siswa-dashboard>
