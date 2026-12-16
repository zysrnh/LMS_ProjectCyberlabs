<x-admin-layout>
    <x-slot:title>Dashboard</x-slot:title>

    @php
        $totalAttemptSelesai = $stats['menunggu_penilaian'] + $stats['selesai'];
        $gradedPct = $totalAttemptSelesai > 0 ? (int) round(($stats['selesai'] / $totalAttemptSelesai) * 100) : 100;
    @endphp

    <div x-data="{ search: '' }" class="flex flex-1 flex-col gap-4 lg:h-full lg:min-h-0">
        {{-- Baris 1: Judul + Search --}}
        <div class="animate-fade-up flex shrink-0 flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="text-[22px] font-semibold text-navy-900 sm:text-[24px]">Dashboard</h1>

            <div class="relative w-full sm:w-72">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                </svg>
                <input
                    type="text"
                    x-model="search"
                    placeholder="Cari siswa atau mapel..."
                    class="h-10 w-full rounded-xl border border-[#E5ECF6] bg-white pl-10 pr-4 text-[13px] text-gray-900 placeholder:text-gray-400 transition duration-150 focus:border-[#1860C3] focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                >
            </div>
        </div>

        {{-- Baris 2: 4 Kartu Ringkas Pastel Solid --}}
        <div class="animate-fade-up grid shrink-0 grid-cols-2 gap-3.5 lg:grid-cols-4" style="animation-delay: 50ms;">
            <div class="rounded-2xl border border-[#1860C3] bg-[#1860C3] p-4 text-white transition duration-200 hover:-translate-y-0.5 hover:shadow-md">
                <p class="text-[12px] font-medium text-white/80">Paket &amp; Kelas</p>
                <p class="mt-1 text-[22px] font-semibold tabular-nums">
                    {{ $stats['paket'] }} <span class="text-[13px] font-normal text-white/80">/ {{ $stats['kelas'] }} kelas</span>
                </p>
            </div>

            <div class="rounded-2xl border border-[#71A9DB]/40 bg-[#EEF5FC] p-4 transition duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <p class="text-[12px] font-medium text-[#3D80CB]">Ujian &amp; Soal</p>
                <p class="mt-1 text-[22px] font-semibold tabular-nums text-[#1860C3]">
                    {{ $stats['ujian'] }} <span class="text-[13px] font-normal text-[#3D80CB]">/ {{ number_format($stats['soal']) }}</span>
                </p>
            </div>

            <div class="rounded-2xl border border-[#E5ECF6] bg-white p-4 transition duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <p class="text-[12px] font-medium text-gray-500">Siswa terdaftar</p>
                <p class="mt-1 text-[22px] font-semibold tabular-nums text-navy-900">{{ $stats['siswa'] }}</p>
            </div>

            <div class="rounded-2xl border border-[#FFBF6B]/50 bg-[#FFF6E8] p-4 transition duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <p class="text-[12px] font-medium text-[#B86E00]">Menunggu penilaian</p>
                <p class="mt-1 text-[22px] font-semibold tabular-nums text-[#9A5300]">
                    {{ $stats['menunggu_penilaian'] }} <span class="text-[13px] font-normal text-[#B86E00]">· {{ $stats['selesai'] }} selesai</span>
                </p>
            </div>
        </div>

        {{-- Baris 3: 2 Kolom Seimbang --}}
        <div class="animate-fade-up grid flex-1 gap-4 lg:min-h-0 lg:grid-cols-12 lg:grid-rows-[minmax(0,1fr)]" style="animation-delay: 100ms;">
            {{-- Kiri: Welcome & Progress --}}
            <div class="flex flex-col justify-between rounded-2xl border border-[#E5ECF6] bg-white p-5 transition-shadow duration-200 hover:shadow-sm lg:col-span-5 lg:h-full lg:min-h-0">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-block rounded-full bg-[#EEF5FC] px-3 py-1 text-[12px] font-medium text-[#1860C3]">
                            Panel {{ ucfirst(auth()->user()->role) }} · PKBM CSBI
                        </span>
                        <span class="text-[12px] font-semibold tabular-nums text-[#1860C3]">{{ $gradedPct }}% dinilai</span>
                    </div>
                    <h2 class="mt-3 text-[19px] font-semibold leading-snug text-navy-900">
                        Halo, {{ auth()->user()->name }}!
                    </h2>
                    <p class="mt-1 text-[13px] leading-relaxed text-gray-500">
                        @if ($stats['menunggu_penilaian'] > 0)
                            Ada <strong class="text-[#1860C3]">{{ $stats['menunggu_penilaian'] }} ujian</strong> yang menunggu penilaian essay atau video.
                        @else
                            Semua ujian yang masuk sudah selesai dinilai.
                        @endif
                    </p>

                    <div class="mt-3.5">
                        <div class="h-2 w-full overflow-hidden rounded-full bg-[#EEF5FC]">
                            <div class="h-full rounded-full bg-[#1860C3] transition-all duration-500" style="width: {{ $gradedPct }}%"></div>
                        </div>
                    </div>

                    <div class="mt-4 flex justify-center">
                        <svg class="animate-float-slow h-20 w-32" viewBox="0 0 180 120" fill="none" aria-hidden="true">
                            <rect x="20" y="72" width="110" height="22" rx="6" fill="#1860C3"/>
                            <rect x="28" y="77" width="94" height="12" rx="3" fill="#71A9DB"/>
                            <rect x="30" y="48" width="110" height="22" rx="6" fill="#FFBF6B"/>
                            <rect x="38" y="53" width="94" height="12" rx="3" fill="#FFD6B3"/>
                            <rect x="44" y="18" width="88" height="34" rx="8" fill="#EEF5FC" stroke="#3D80CB" stroke-width="2.5"/>
                            <circle cx="62" cy="35" r="5" fill="#1860C3"/>
                            <rect x="74" y="30" width="44" height="4" rx="2" fill="#3D80CB"/>
                            <rect x="74" y="38" width="32" height="4" rx="2" fill="#71A9DB"/>
                            <circle cx="152" cy="24" r="7" fill="#FFD6B3"/>
                            <circle cx="14" cy="36" r="4" fill="#71A9DB"/>
                        </svg>
                    </div>
                </div>

                <div class="mt-3 flex flex-col gap-2">
                    <a
                        href="{{ route('admin.hasil.index') }}"
                        class="group flex h-[42px] w-full items-center justify-center gap-2 rounded-full bg-[#1860C3] px-5 text-[13px] font-semibold text-white transition duration-150 hover:-translate-y-0.5 hover:bg-[#3D80CB] hover:shadow-md active:scale-[0.99]"
                    >
                        <span>Lihat Semua Hasil Ujian</span>
                        <span class="transition-transform group-hover:translate-x-1">→</span>
                    </a>
                    <a
                        href="{{ route('admin.ujian.index') }}"
                        class="flex h-[40px] w-full items-center justify-center rounded-full border border-[#E5ECF6] bg-[#F7F9FC] px-4 text-[13px] font-medium text-navy-900 transition hover:border-[#71A9DB] hover:bg-[#EEF5FC]"
                    >
                        Kelola Ujian &amp; Soal
                    </a>
                </div>
            </div>

            {{-- Kanan: Daftar Perlu Penilaian (internal scroll) --}}
            <div class="flex flex-col rounded-2xl border border-[#E5ECF6] bg-white p-5 transition-shadow duration-200 hover:shadow-sm lg:col-span-7 lg:h-full lg:min-h-0">
                <div class="mb-3 flex shrink-0 items-center justify-between">
                    <h2 class="text-[15px] font-semibold text-navy-900">Perlu Penilaian</h2>
                    <a href="{{ route('admin.hasil.index') }}" class="text-[12px] font-medium text-[#1860C3] hover:underline">Lihat semua</a>
                </div>

                <div class="min-h-0 flex-1 divide-y divide-[#E5ECF6] overflow-y-auto pr-1">
                    @forelse ($perluPenilaian as $attempt)
                        @php
                            $searchHaystack = strtolower($attempt->user->name . ' ' . $attempt->ujian->kelas->nama . ' ' . $attempt->ujian->mataPelajaran->nama);
                        @endphp
                        <div
                            x-show="!search || {{ json_encode($searchHaystack) }}.includes(search.toLowerCase())"
                            class="group flex items-center justify-between gap-3 rounded-xl px-2 py-2.5 transition duration-150 hover:bg-[#F7F9FC]"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-[14px] font-medium text-gray-900 transition-colors group-hover:text-[#1860C3]">{{ $attempt->user->name }}</p>
                                <p class="truncate text-[12px] text-gray-500">
                                    {{ $attempt->ujian->kelas->nama }} · {{ $attempt->ujian->mataPelajaran->nama }}
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                <span class="text-[12px] font-medium tabular-nums text-gray-600">
                                    PG {{ $attempt->nilai_pg !== null ? number_format($attempt->nilai_pg, 1) : '—' }}
                                </span>
                                <a
                                    href="{{ route('admin.hasil.show', $attempt) }}"
                                    class="inline-flex items-center gap-1 rounded-full bg-[#EEF5FC] px-3.5 py-1 text-[12px] font-semibold text-[#1860C3] transition hover:bg-[#1860C3] hover:text-white"
                                >
                                    <span>Nilai</span>
                                    <span class="transition-transform group-hover:translate-x-0.5">→</span>
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center text-[13px] text-gray-500">
                            Semua ujian sudah dinilai.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
