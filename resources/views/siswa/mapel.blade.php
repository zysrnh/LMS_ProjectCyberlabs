<x-siswa-layout>
    <x-slot:title>Pilih mata pelajaran</x-slot:title>

    @php
        $totalMapel = $ujianList->count();
        $selesaiCount = $ujianList->filter(function ($u) use ($attempts) {
            $a = $attempts->get($u->id);
            return $a && in_array($a->status, ['selesai', 'menunggu_penilaian'], true);
        })->count();

        $sortedUjian = $ujianList->sortBy(function ($u) use ($attempts) {
            $a = $attempts->get($u->id);
            if (! $a) {
                return 1; // Belum
            }
            return $a->status === 'berlangsung' ? 0 : 2; // Berlangsung paling atas, Selesai di bawah
        })->values();
    @endphp

    <div class="mx-auto min-h-screen w-full max-w-exam px-4 py-6 sm:px-8 sm:py-8">
        {{-- Header --}}
        <header class="mb-8 flex items-center justify-between gap-4 border-b border-gray-200 pb-4">
            <div class="flex shrink-0 items-center gap-2.5">
                <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-8 w-auto object-contain">
                <span class="text-[14px] font-semibold text-navy-900">PKBM CSBI</span>
            </div>
            <div class="min-w-0 text-right">
                <p class="truncate text-[14px] font-medium text-gray-900">{{ $siswa->name }}</p>
                <p class="truncate text-[13px] tabular-nums text-gray-500">
                    {{ $siswa->nis }} · {{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}
                </p>
            </div>
        </header>

        {{-- Stepper sederhana --}}
        <div class="mb-6 flex items-center gap-4 border-b border-gray-200 pb-3 text-[14px]">
            <span class="text-gray-500">1. Identitas</span>
            <span class="text-gray-200">/</span>
            <span class="-mb-[13px] border-b-2 border-orange-500 pb-3 font-medium text-navy-900">2. Pilih mata pelajaran</span>
            <span class="text-gray-200">/</span>
            <span class="text-gray-500">3. Kerjakan</span>
        </div>

        <div class="mb-6">
            <h1 class="text-[24px] font-semibold text-navy-900">Pilih mata pelajaran</h1>
            @if ($totalMapel > 0)
                <p class="mt-1 text-[14px] tabular-nums text-gray-500">
                    {{ $selesaiCount }} dari {{ $totalMapel }} mata pelajaran selesai
                </p>
            @endif
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            @forelse ($sortedUjian as $ujian)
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
                            class="group flex w-full items-center justify-between rounded-lg border border-gray-200 bg-white p-4 text-left transition duration-150 hover:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                        >
                            <div>
                                <h2 class="text-[16px] font-medium text-gray-900">{{ $ujian->mataPelajaran->nama }}</h2>
                                <p class="mt-0.5 text-[13px] tabular-nums text-gray-500">
                                    {{ $ujian->pg_count + $ujian->essay_count }} soal · {{ $ujian->durasi_menit }} menit
                                </p>
                            </div>
                            <div class="shrink-0 text-right">
                                <span class="inline-flex items-center gap-1.5 text-[13px] text-gray-900">
                                    <span class="h-2 w-2 rounded-full {{ $dotClass }}"></span>
                                    <span>{{ $statusLabel }}</span>
                                </span>
                                <p class="mt-1 text-[13px] font-medium text-indigo-600 group-hover:underline">
                                    {{ $isProgress ? 'Lanjutkan →' : 'Mulai →' }}
                                </p>
                            </div>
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
