<x-siswa-layout>
    <x-slot:title>Jawaban terkirim</x-slot:title>

    <div class="mx-auto flex min-h-screen w-full max-w-exam flex-col items-center justify-center p-4 text-center sm:p-8">
        <div class="w-full max-w-[420px]">
            <h1 class="mb-2 text-[24px] font-semibold text-navy-900">Jawaban terkirim</h1>
            <p class="mb-6 text-[15px] text-gray-500">
                Ujian {{ $attempt->ujian->mataPelajaran->nama }} ({{ $attempt->ujian->kelas->nama }}) telah selesai dan tercatat untuk {{ $siswa->name }}.
            </p>
            <a
                href="{{ route('ujian.mapel') }}"
                class="inline-flex h-[44px] items-center justify-center rounded bg-navy-900 px-6 text-[14px] font-medium text-white transition duration-150 hover:bg-navy-800 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
            >
                Kembali ke daftar mapel
            </a>
        </div>
    </div>
</x-siswa-layout>
