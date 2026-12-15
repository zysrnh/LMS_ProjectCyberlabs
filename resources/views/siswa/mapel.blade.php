<x-siswa-layout>
    <x-slot:title>Dashboard Ujian</x-slot:title>

    @php
        $totalMapel = $ujianList->count();
        $berlangsungCount = $ujianList->filter(fn ($u) => ($attempts->get($u->id)?->status ?? null) === 'berlangsung')->count();
        $selesaiCount = $ujianList->filter(function ($u) use ($attempts) {
            $a = $attempts->get($u->id);
            return $a && in_array($a->status, ['selesai', 'menunggu_penilaian'], true);
        })->count();
        $belumCount = $totalMapel - $berlangsungCount - $selesaiCount;

        $sortedUjian = $ujianList->sortBy(function ($u) use ($attempts) {
            $a = $attempts->get($u->id);
            if (! $a) {
                return 1;
            }
            return $a->status === 'berlangsung' ? 0 : 2;
        })->values();
    @endphp

    <div class="flex min-h-screen flex-col lg:flex-row">
        {{-- Header mobile --}}
        <header class="border-b border-gray-200 bg-white px-4 py-3 lg:hidden">
            <div class="mb-2 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-7 w-auto object-contain">
                    <span class="text-[15px] font-semibold text-navy-900">PKBM CSBI</span>
                </div>
                <form method="POST" action="{{ route('ujian.identitas.ganti') }}">
                    @csrf
                    <button type="submit" class="text-[14px] text-gray-500 hover:text-navy-900">Ganti identitas</button>
                </form>
            </div>
            <div class="flex items-center justify-between text-[13px] text-gray-500">
                <span class="font-medium text-indigo-600">Dashboard Ujian</span>
                <span class="truncate tabular-nums">{{ $siswa->name }} · {{ $siswa->nis }}</span>
            </div>
        </header>

        {{-- Sidebar desktop --}}
        <aside class="hidden w-[200px] shrink-0 flex-col justify-between border-r border-gray-200 bg-white p-4 lg:flex">
            <div>
                <div class="mb-6 flex items-center gap-2.5 px-3 pt-2">
                    <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-8 w-auto object-contain">
                    <span class="text-[15px] font-semibold text-navy-900">PKBM CSBI</span>
                </div>
                <nav class="space-y-1">
                    <a
                        href="{{ route('ujian.mapel') }}"
                        class="block rounded bg-indigo-50 px-3 py-2 text-[14px] font-medium text-indigo-600 transition duration-150"
                    >
                        Dashboard Ujian
                    </a>
                </nav>
            </div>

            <div class="border-t border-gray-200 pt-4">
                <p class="truncate px-3 text-[13px] font-medium text-gray-900">{{ $siswa->name }}</p>
                <p class="truncate px-3 text-[12px] tabular-nums text-gray-500">{{ $siswa->nis }}</p>
                <p class="mb-3 truncate px-3 text-[12px] text-gray-500">
                    {{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}
                </p>
                <form method="POST" action="{{ route('ujian.identitas.ganti') }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-full rounded px-3 py-2 text-left text-[14px] text-gray-500 transition duration-150 hover:bg-gray-50 hover:text-navy-900 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                    >
                        Ganti identitas
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main content --}}
        <main class="flex-1 p-4 sm:p-8">
            <div class="mx-auto w-full max-w-admin">
                <div class="mb-6">
                    <h1 class="text-[24px] font-semibold text-navy-900">Dashboard</h1>
                    <p class="mt-1 text-[14px] text-gray-500">
                        {{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}
                    </p>
                </div>

                {{-- Ringkasan angka --}}
                <div class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <div class="rounded-lg border border-gray-200 bg-white p-5">
                        <p class="text-[13px] text-gray-500">Total mapel</p>
                        <p class="mt-1 text-[24px] font-semibold tabular-nums text-navy-900">
                            {{ $totalMapel }}
                        </p>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-white p-5">
                        <p class="text-[13px] text-gray-500">Belum dikerjakan</p>
                        <p class="mt-1 text-[24px] font-semibold tabular-nums text-navy-900">
                            {{ $belumCount }}
                        </p>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-white p-5">
                        <p class="text-[13px] text-gray-500">Berlangsung</p>
                        <p class="mt-1 text-[24px] font-semibold tabular-nums {{ $berlangsungCount > 0 ? 'text-orange-500' : 'text-navy-900' }}">
                            {{ $berlangsungCount }}
                        </p>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-white p-5">
                        <p class="text-[13px] text-gray-500">Selesai</p>
                        <p class="mt-1 text-[24px] font-semibold tabular-nums text-success">
                            {{ $selesaiCount }}
                        </p>
                    </div>
                </div>

                {{-- Daftar mata pelajaran --}}
                <div class="mb-3">
                    <h2 class="text-[18px] font-semibold text-navy-900">Daftar mata pelajaran</h2>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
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
                                    <h3 class="text-[16px] font-medium text-gray-900">{{ $ujian->mataPelajaran->nama }}</h3>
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
                                        <h3 class="text-[16px] font-medium text-gray-900">{{ $ujian->mataPelajaran->nama }}</h3>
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
                        <div class="col-span-full rounded-lg border border-gray-200 bg-white p-8 text-center text-[14px] text-gray-500">
                            Belum ada ujian aktif untuk kelas ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </main>
    </div>
</x-siswa-layout>
