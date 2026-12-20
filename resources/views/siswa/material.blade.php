<x-siswa-dashboard :siswa="$siswa" title="Materi belajar" :exams-open="$examsOpen">
    <div class="lesson-space student-reading-page break-words" data-unread-pdfs="{{ json_encode($unreadPdfs) }}">
        <div class="reading-layout">
            <aside class="reading-sidebar" aria-label="Sampul dan daftar materi" x-data="{
                observer: null,
                updateSticky() {
                    const stack = this.$refs.stack;
                    if (!stack) return;
                    this.$el.classList.add('is-sticky');
                    const detail = this.$el.parentElement.querySelector('.reading-detail');
                    const fits = window.innerWidth >= 1024 && stack.offsetHeight + 48 <= window.innerHeight
                        && detail.offsetHeight + 96 > window.innerHeight;
                    this.$el.classList.toggle('is-sticky', fits);
                },
                init() {
                    this.$nextTick(() => {
                        this.observer = new ResizeObserver(() => this.updateSticky());
                        this.observer.observe(this.$refs.stack);
                        this.observer.observe(this.$el.parentElement.querySelector('.reading-detail'));
                        this.updateSticky();
                    });
                },
                destroy() { this.observer?.disconnect(); }
            }" @resize.window.debounce.150ms="updateSticky()">
                <div class="reading-sidebar-stack" x-ref="stack">
                <div class="reading-cover-stage">
                    @if($item->cover)
                        <img class="reading-cover-image" src="{{ route('student.materials.file', [$item, 'cover']) }}" alt="">
                    @else
                        <div class="reading-cover"><x-material-cover :row="$item"/></div>
                    @endif
                </div>
                <section class="reading-queue lesson-card">
                    <h2>Belum selesai</h2>
                    <p class="reading-queue-count">{{ $unfinished->count() }} materi</p>
                    @forelse($unfinished as $lesson)
                        <a class="reading-queue-item" href="{{ route('student.materials.show', $lesson) }}" @if($lesson->id === $item->id) aria-current="page" @endif>
                            <span class="min-w-0">
                                <small>{{ $lesson->subject->nama }} · {{ $lesson->chapter }}</small>
                                <strong>{{ $lesson->title }}</strong>
                            </span>
                            <x-admin-icon name="next" class="h-4 w-4 shrink-0 text-blue-600"/>
                        </a>
                    @empty
                        <p class="reading-queue-empty">Semua materi sudah selesai.</p>
                    @endforelse
                    <a class="reading-back" href="{{ route('student.materials') }}">Semua materi <x-admin-icon name="next" class="h-4 w-4"/></a>
                </section>
                </div>
            </aside>
            <div class="reading-detail">
        <article id="materi-baca" class="lesson-card material-reading-card" @unless($progress->completed_at) data-study-url="{{ route('student.materials.track',$item) }}" @endunless>
            <div class="material-reading-header">
                <div class="min-w-0">
                <p class="reading-subject">{{ $item->subject->nama }} · {{ $item->chapter }} @if($item->subchapter && strcasecmp(trim($item->subchapter), trim($item->title)) !== 0) · {{ $item->subchapter }} @endif</p>
                <h1 class="reading-title">{{ $item->title }}</h1>
                @if($progress->completed_at)
                    <p class="mt-2 text-sm text-teal-700">Selesai dalam {{ $progress->duration($progress->elapsedSeconds()) }} sejak pertama dibuka</p>
                @else
                    <p class="reading-intro">Baca materi, lalu tandai selesai untuk melanjutkan.</p>
                @endif
                </div>
            </div>
            <div class="reading-content">
            @if($item->body !== null)<div class="reading-text"><h2>Isi materi</h2><p class="whitespace-pre-wrap">{{ $item->body }}</p></div>@endif
            @if($item->youtube_id)
                <iframe class="aspect-video w-full max-w-3xl rounded-2xl" title="{{ $item->title }}" src="https://www.youtube-nocookie.com/embed/{{ $item->youtube_id }}" allowfullscreen></iframe>
            @endif
            @foreach($item->files as $key => $file)
                @php($url = route('student.materials.file', [$item,$key]))
                @php($position = $positions->get($key))
                @if($file['type'] === 'application/pdf')
                    <x-pdf-reader :url="$url" :download-url="$url" :file="$file" :item="$item" :position="$position" :file-id="$key" :completed="(bool) $progress->completed_at"/>
                @elseif(str_starts_with($file['type'],'image/'))
                    <img src="{{ $url }}" alt="{{ $file['name'] }}" class="max-h-96 rounded-xl object-contain">
                @endif
                @unless($file['type'] === 'application/pdf')
                    <a href="{{ $url }}" download class="reading-download">↓ Unduh {{ $file['name'] }}</a>
                @endunless
                @isset($file['original'])
                    <a href="{{ $url }}?original=1" download class="inline-flex min-h-10 items-center font-medium text-blue-700 hover:underline">↓ Unduh Word asli</a>
                @endisset
            @endforeach
            </div>
            <form action="{{ route('student.materials.complete',$item) }}" method="post" class="reading-actions">
                @csrf
                @if($progress->completed_at)
                    <p class="flex items-center gap-2 font-semibold text-teal-700"><x-admin-icon name="checked"/> Materi selesai</p>
                @else
                    <button class="lesson-btn primary" data-complete-material @disabled(! $readingFinished)><x-admin-icon name="checked"/> Tandai selesai</button>
                    <p class="mt-2 text-sm text-slate-600" data-reading-hint @if($readingFinished) hidden @endif>Buka semua halaman PDF untuk menandai materi selesai.</p>
                @endif
                @if($item->quizAvailable($progress) && $item->quiz)
                    <a href="#kuis" class="lesson-btn primary">Kerjakan kuis</a>
                @endif
            </form>
        </article>
        @if($item->quiz)
            @if($item->quizAvailable($progress))
                @include('siswa.material-quiz')
            @else
                <section id="kuis" class="lesson-card quiz-access-panel reading-quiz-status">
                    <div class="quiz-lock-icon"><x-admin-icon name="lock"/></div>
                    <div class="min-w-0 flex-1">
                        <p class="quiz-eyebrow">Kuis materi · {{ count($item->quiz) }} soal</p>
                        <h2 class="text-lg font-bold">{{ $item->quiz_access === 'teacher' ? 'Menunggu guru membuka kuis' : 'Selesaikan materi dulu' }}</h2>
                        <p class="text-sm text-slate-600">{{ $item->quiz_access === 'teacher' ? 'Kuis tersedia saat guru membukanya untuk kelasmu.' : 'Setelah membaca, tekan Tandai selesai untuk mengakses kuis.' }}</p>
                    </div>
                    <button class="lesson-btn" disabled><x-admin-icon name="lock"/> Kuis terkunci</button>
                </section>
            @endif
        @endif
            </div>
        </div>
    </div>
</x-siswa-dashboard>
