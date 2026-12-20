<x-siswa-layout>
    <x-slot:title>Jawaban terkirim</x-slot:title>

    @php
        $videoSoals = $attempt->ujian->soal ?? collect();
        $jawabanMap = ($attempt->jawaban ?? collect())->keyBy('soal_id');
        $hasPendingVideo = $attempt->status === 'menunggu_penilaian' && $videoSoals->contains(fn ($s) => empty($jawabanMap->get($s->id)?->file_path));
    @endphp

    <div class="mx-auto flex min-h-screen w-full max-w-exam flex-col items-center justify-center bg-[#F7F9FC] p-4 text-center sm:p-8">
        <div class="w-full max-w-[460px] rounded-2xl border border-[#E5ECF6] bg-white p-7 shadow-sm">
            <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-[#ECFDF3] text-success">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                </svg>
            </div>
            <h1 class="mb-2 text-[22px] font-semibold text-navy-900">Jawaban terkirim</h1>
            <p class="mb-5 text-[14.5px] text-gray-500">
                Ujian {{ $attempt->ujian->mataPelajaran->nama }} ({{ $attempt->ujian->kelas->nama }}) telah selesai dan tercatat untuk {{ $siswa->name }}.
            </p>

            @if ($hasPendingVideo && \App\Models\ExamAccess::isOpen())
                <div class="mb-5 rounded-xl border border-[#FFD6B3] bg-[#FFF6E8] p-3.5 text-[13px] text-[#9A5300]">
                    Masih ada tugas video yang belum diupload. Kamu bisa mengunggahnya menyusul lewat menu <strong>Nilai</strong> sebelum dinilai guru.
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-center gap-3">
                @if ($hasPendingVideo && \App\Models\ExamAccess::isOpen())
                    <a
                        href="{{ route('ujian.nilai') }}"
                        class="ui-primary inline-flex h-[42px] items-center justify-center rounded-xl border border-[#1860C3] bg-[#EEF5FC] px-5 text-[13.5px] font-semibold text-[#1860C3] transition hover:bg-[#1860C3] hover:text-white"
                    >
                        Upload Video Sekarang
                    </a>
                @endif
                <a
                    href="{{ route('student.dashboard') }}"
                    class="ui-primary inline-flex h-[42px] items-center justify-center rounded-xl bg-[#1860C3] px-5 text-[13.5px] font-semibold text-white transition hover:bg-[#3D80CB]"
                >
                    Kembali ke dashboard siswa
                </a>
            </div>
        </div>
    </div>
</x-siswa-layout>
