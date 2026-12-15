<x-admin-layout>
    <x-slot:title>{{ $ujian->mataPelajaran->nama }} — {{ $ujian->kelas->nama }}</x-slot:title>

    <div class="mb-4">
        <a
            href="{{ route('admin.ujian.index', ['paket_id' => $ujian->paket_id, 'kelas_id' => $ujian->kelas_id]) }}"
            class="inline-flex items-center text-[14px] font-medium text-indigo-600 transition duration-150 hover:underline focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
        >
            ← Kembali ke daftar ujian
        </a>
    </div>

    <div class="mb-6 border-b border-gray-200 pb-4">
        <h1 class="mb-2 text-[24px] font-semibold text-navy-900">{{ $ujian->mataPelajaran->nama }}</h1>
        <p class="text-[14px] text-gray-500">
            <span>{{ $ujian->paket->nama }}</span>
            <span class="mx-2">·</span>
            <span>{{ $ujian->kelas->nama }}</span>
            <span class="mx-2">·</span>
            <span class="tabular-nums">{{ $ujian->durasi_menit }} menit</span>
            <span class="mx-2">·</span>
            <span class="tabular-nums text-gray-900">{{ $ujian->soal->where('tipe', 'pg')->count() }} PG</span>
            <span class="mx-2">·</span>
            <span class="tabular-nums text-gray-900">{{ $ujian->soal->where('tipe', 'essay')->count() }} Essay</span>
        </p>
    </div>

    <div class="space-y-4">
        @forelse ($ujian->soal as $index => $soal)
            <div class="rounded-lg border border-gray-200 bg-white p-5 sm:p-6">
                <div class="mb-3 flex items-center justify-between text-[13px] text-gray-500">
                    <span>Soal {{ $index + 1 }} · {{ $soal->tipe === 'pg' ? 'Pilihan ganda' : ($soal->tipe === 'video' ? 'Upload video' : 'Essay') }}</span>
                    <span class="tabular-nums">Bobot {{ number_format($soal->bobot, 0) }}</span>
                </div>

                <p class="mb-4 text-[17px] leading-[1.7] text-gray-900">{{ $soal->pertanyaan }}</p>

                @if ($soal->tipe === 'pg')
                    <div class="space-y-2">
                        @foreach ($soal->opsi as $opsi)
                            <div class="flex items-start gap-3 rounded border px-3.5 py-2.5 text-[14px] {{ $opsi->is_benar ? 'border-success bg-gray-50' : 'border-gray-200 bg-white' }}">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border text-[13px] font-medium {{ $opsi->is_benar ? 'border-success bg-success text-white' : 'border-gray-200 text-gray-500' }}">
                                    {{ $opsi->label }}
                                </span>
                                <span class="pt-0.5 {{ $opsi->is_benar ? 'font-medium text-gray-900' : 'text-gray-900' }}">
                                    {{ $opsi->teks }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @elseif ($soal->tipe === 'video')
                    <p class="text-[13px] text-gray-500">Jawaban upload video siswa (dinilai admin/guru).</p>
                @else
                    <p class="text-[13px] text-gray-500">Jawaban teks bebas (dinilai admin).</p>
                @endif
            </div>
        @empty
            <div class="rounded-lg border border-gray-200 bg-white p-8 text-center text-[14px] text-gray-500">
                Belum ada soal yang berhasil diekstrak untuk ujian ini.
            </div>
        @endforelse
    </div>
</x-admin-layout>
