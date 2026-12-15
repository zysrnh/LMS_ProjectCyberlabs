<x-siswa-layout>
    <x-slot:title>Pilih mata pelajaran</x-slot:title>

    <div class="mx-auto min-h-screen w-full max-w-exam p-4 sm:p-8">
        {{-- Header --}}
        <header class="mb-8 flex items-center justify-between border-b border-gray-200 pb-4">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-8 w-auto object-contain">
                <span class="text-[14px] font-semibold text-navy-900">PKBM CSBI</span>
            </div>
            <div class="text-right">
                <p class="text-[14px] font-medium text-gray-900">{{ $siswa->name }}</p>
                <p class="text-[13px] tabular-nums text-gray-500">
                    {{ $siswa->nis }} · {{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}
                </p>
            </div>
        </header>

        {{-- Stepper sederhana --}}
        <div class="mb-6 flex items-center gap-4 border-b border-gray-200 pb-3 text-[14px]">
            <span class="text-gray-500">1. Identitas</span>
            <span class="text-gray-200">/</span>
            <span class="border-b-2 border-orange-500 pb-3 -mb-[13px] font-medium text-navy-900">2. Pilih mata pelajaran</span>
            <span class="text-gray-200">/</span>
            <span class="text-gray-500">3. Kerjakan</span>
        </div>

        <h1 class="mb-6 text-[24px] font-semibold text-navy-900">Pilih mata pelajaran</h1>

        <div class="grid gap-3 sm:grid-cols-2">
            @forelse ($ujianList as $ujian)
                @php
                    $attempt = $attempts->get($ujian->id);
                    $status = $attempt ? $attempt->status : 'belum';
                    $isDone = in_array($status, ['selesai', 'menunggu_penilaian'], true);
                    $isProgress = $status === 'berlangsung';

                    $statusLabel = match (true) {
                        $isDone => 'Selesai',
                        $isProgress => 'Berlangsung',
                        default => 'Belum',
                    };
                    $dotClass = match (true) {
                        $isDone => 'bg-success',
                        $isProgress => 'bg-orange-500',
                        default => 'bg-gray-500',
                    };
                @endphp

                @if ($isDone)
                    <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-white p-4 opacity-60">
                        <div>
                            <h2 class="text-[16px] font-medium text-gray-900">{{ $ujian->mataPelajaran->nama }}</h2>
                            <p class="mt-0.5 text-[13px] tabular-nums text-gray-500">
                                {{ $ujian->pg_count + $ujian->essay_count }} soal · {{ $ujian->durasi_menit }} menit
                            </p>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1.5 text-[13px] text-gray-900">
                            <span class="h-2 w-2 rounded-full {{ $dotClass }}"></span>
                            <span>{{ $statusLabel }}</span>
                        </span>
                    </div>
                @else
                    <form method="POST" action="{{ route('ujian.mulai', $ujian) }}">
                        @csrf
                        <button
                            type="submit"
                            class="flex w-full items-center justify-between rounded-lg border border-gray-200 bg-white p-4 text-left transition duration-150 hover:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                        >
                            <div>
                                <h2 class="text-[16px] font-medium text-gray-900">{{ $ujian->mataPelajaran->nama }}</h2>
                                <p class="mt-0.5 text-[13px] tabular-nums text-gray-500">
                                    {{ $ujian->pg_count + $ujian->essay_count }} soal · {{ $ujian->durasi_menit }} menit
                                </p>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1.5 text-[13px] text-gray-900">
                                <span class="h-2 w-2 rounded-full {{ $dotClass }}"></span>
                                <span>{{ $statusLabel }}</span>
                            </span>
                        </button>
                    </form>
                @endif
            @empty
                <div class="col-span-2 rounded-lg border border-gray-200 bg-white p-8 text-center text-[14px] text-gray-500">
                    Belum ada ujian aktif untuk kelas ini.
                </div>
            @endforelse
        </div>

        <div class="mt-8">
            <form method="POST" action="{{ route('ujian.identitas.ganti') }}">
                @csrf
                <button
                    type="submit"
                    class="rounded px-3 py-2 text-[14px] font-medium text-indigo-600 transition duration-150 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                >
                    ← Ganti identitas
                </button>
            </form>
        </div>
    </div>
</x-siswa-layout>
