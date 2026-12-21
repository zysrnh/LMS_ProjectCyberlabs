<x-admin-layout>
    <x-slot:title>Pengumpulan tugas</x-slot:title>
    <div class="lesson-space space-y-5 break-words">
        <a class="inline-flex min-h-10 items-center gap-2 font-medium text-blue-700 transition hover:-translate-x-1" href="{{ route('admin.materi.show', $item) }}"><x-admin-icon name="next" class="rotate-180"/> Kembali ke materi</a>
        <header>
            <p class="text-sm font-semibold text-blue-700">{{ $item->kelas->paket->nama }} · {{ $item->kelas->nama }} · {{ $item->subject->nama }}</p>
            <h1 class="text-2xl font-bold">Pengumpulan {{ $item->title }}</h1>
            <p class="mt-1 text-slate-600">{{ $submissions->count() }} kiriman siswa</p>
        </header>
        <section class="lesson-card">
            <div class="grid gap-3">
                @forelse($submissions as $submission)
                    <article class="rounded-2xl border border-blue-100 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="font-semibold">{{ $submission->user->name }}</h2>
                                <p class="text-sm text-slate-600">Dikirim {{ $submission->submitted_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
                            </div>
                            <a class="font-medium text-blue-700 hover:underline" href="{{ route('admin.materi.submissions.file', [$item, $submission]) }}">Unduh jawaban</a>
                        </div>
                        <form class="mt-4 grid gap-3 border-t border-blue-100 pt-4 sm:grid-cols-[160px_1fr_auto] sm:items-end" method="post" action="{{ route('admin.materi.submissions.grade', [$item, $submission]) }}">
                            @csrf @method('PATCH')
                            <div>
                                <label for="score-{{ $submission->id }}">Nilai (maks. {{ $item->assignment_max_score ?? 100 }})</label>
                                <input class="lesson-input" id="score-{{ $submission->id }}" type="number" min="0" max="{{ $item->assignment_max_score ?? 100 }}" step="0.01" name="score" value="{{ $submission->score }}">
                            </div>
                            <div>
                                <label for="feedback-{{ $submission->id }}">Komentar</label>
                                <input class="lesson-input" id="feedback-{{ $submission->id }}" name="feedback" maxlength="5000" value="{{ $submission->feedback }}" placeholder="Komentar untuk siswa">
                            </div>
                            <button class="lesson-btn primary">Simpan nilai</button>
                        </form>
                    </article>
                @empty
                    <p class="py-12 text-center text-slate-500">Belum ada siswa yang mengirim jawaban.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-admin-layout>
