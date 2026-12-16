<x-admin-layout>
    <x-slot:title>Dashboard</x-slot:title>

    <div x-data="{ search: '' }">
        {{-- Search bar atas --}}
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="text-[24px] font-semibold text-navy-900">Dashboard</h1>

            <div class="relative w-full sm:w-72">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                </svg>
                <input
                    type="text"
                    x-model="search"
                    placeholder="Cari siswa atau mapel..."
                    class="h-10 w-full rounded-xl border border-[#E5ECF6] bg-white pl-10 pr-4 text-[13px] text-gray-900 placeholder:text-gray-400 focus:border-[#1860C3] focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                >
            </div>
        </div>

        {{-- Welcome Banner --}}
        <div class="mb-6 flex flex-col items-start justify-between gap-6 rounded-2xl border border-[#E5ECF6] bg-white p-6 sm:flex-row sm:items-center">
            <div class="max-w-lg">
                <span class="inline-block rounded-full bg-[#EEF5FC] px-3 py-1 text-[12px] font-medium text-[#1860C3]">
                    Panel {{ ucfirst(auth()->user()->role) }} · PKBM CSBI
                </span>
                <h2 class="mt-3 text-[20px] font-semibold text-navy-900">
                    Selamat datang kembali, {{ auth()->user()->name }}!
                </h2>
                <p class="mt-1 text-[14px] text-gray-500">
                    @if ($stats['menunggu_penilaian'] > 0)
                        Ada <span class="font-semibold text-[#1860C3]">{{ $stats['menunggu_penilaian'] }} ujian</span> yang menunggu penilaian essay atau video.
                    @else
                        Semua ujian yang masuk sudah selesai dinilai.
                    @endif
                </p>
                <div class="mt-4 flex flex-wrap gap-2.5">
                    <a
                        href="{{ route('admin.hasil.index') }}"
                        class="inline-flex items-center gap-2 rounded-full bg-[#1860C3] px-5 py-2 text-[13px] font-medium text-white transition hover:bg-[#3D80CB]"
                    >
                        <span>Lihat Hasil Ujian</span>
                        <span aria-hidden="true">→</span>
                    </a>
                    <a
                        href="{{ route('admin.ujian.index') }}"
                        class="inline-flex items-center gap-2 rounded-full border border-[#E5ECF6] bg-[#F7F9FC] px-4 py-2 text-[13px] font-medium text-navy-900 transition hover:border-[#71A9DB] hover:bg-[#EEF5FC]"
                    >
                        Kelola Ujian &amp; Soal
                    </a>
                </div>
            </div>

            {{-- Ilustrasi flat pastel --}}
            <svg class="hidden h-28 w-40 shrink-0 sm:block" viewBox="0 0 180 120" fill="none" aria-hidden="true">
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

        {{-- Ringkasan angka (kartu pastel solid) --}}
        <div class="mb-7 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-2xl border border-[#71A9DB]/30 bg-[#EEF5FC] p-5">
                <p class="text-[13px] font-medium text-[#3D80CB]">Paket &amp; Kelas</p>
                <p class="mt-1.5 text-[24px] font-semibold tabular-nums text-[#1860C3]">
                    {{ $stats['paket'] }}
                    <span class="text-[13px] font-normal text-[#3D80CB]">/ {{ $stats['kelas'] }} kelas</span>
                </p>
            </div>

            <div class="rounded-2xl border border-[#E5ECF6] bg-white p-5">
                <p class="text-[13px] font-medium text-gray-500">Ujian &amp; Soal</p>
                <p class="mt-1.5 text-[24px] font-semibold tabular-nums text-navy-900">
                    {{ $stats['ujian'] }}
                    <span class="text-[13px] font-normal text-gray-500">/ {{ number_format($stats['soal']) }} soal</span>
                </p>
            </div>

            <div class="rounded-2xl border border-[#E5ECF6] bg-white p-5">
                <p class="text-[13px] font-medium text-gray-500">Siswa terdaftar</p>
                <p class="mt-1.5 text-[24px] font-semibold tabular-nums text-navy-900">
                    {{ $stats['siswa'] }}
                </p>
            </div>

            <div class="rounded-2xl border border-[#FFBF6B]/40 bg-[#FFF6E8] p-5">
                <p class="text-[13px] font-medium text-[#B86E00]">Menunggu penilaian</p>
                <p class="mt-1.5 text-[24px] font-semibold tabular-nums text-[#9A5300]">
                    {{ $stats['menunggu_penilaian'] }}
                    <span class="text-[13px] font-normal text-[#B86E00]">· {{ $stats['selesai'] }} selesai</span>
                </p>
            </div>
        </div>

        {{-- Daftar perlu penilaian --}}
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-[17px] font-semibold text-navy-900">Perlu penilaian</h2>
            <a
                href="{{ route('admin.hasil.index') }}"
                class="rounded-full border border-[#E5ECF6] bg-white px-3.5 py-1 text-[13px] font-medium text-[#1860C3] transition hover:border-[#71A9DB] hover:bg-[#EEF5FC]"
            >
                Lihat semua →
            </a>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-[#E5ECF6] bg-white">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-[#E5ECF6] bg-[#F7F9FC] text-[12px] font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3.5">Siswa</th>
                        <th class="px-5 py-3.5">Kelas</th>
                        <th class="px-5 py-3.5">Mata pelajaran</th>
                        <th class="px-5 py-3.5 text-right">PG</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5ECF6] text-[14px]">
                    @forelse ($perluPenilaian as $attempt)
                        @php
                            $searchHaystack = strtolower($attempt->user->name . ' ' . $attempt->ujian->kelas->nama . ' ' . $attempt->ujian->mataPelajaran->nama);
                        @endphp
                        <tr
                            x-show="!search || {{ json_encode($searchHaystack) }}.includes(search.toLowerCase())"
                            class="h-[54px] transition duration-150 hover:bg-[#F7F9FC]"
                        >
                            <td class="px-5 py-3">
                                <div class="font-medium text-gray-900">{{ $attempt->user->name }}</div>
                                @if ($attempt->user->nis)
                                    <div class="text-[12px] tabular-nums text-gray-500">{{ $attempt->user->nis }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-gray-700">{{ $attempt->ujian->kelas->nama }}</td>
                            <td class="px-5 py-3 text-gray-900">{{ $attempt->ujian->mataPelajaran->nama }}</td>
                            <td class="px-5 py-3 text-right tabular-nums text-gray-900">
                                {{ $attempt->nilai_pg !== null ? number_format($attempt->nilai_pg, 1) : '—' }}
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a
                                    href="{{ route('admin.hasil.show', $attempt) }}"
                                    class="inline-flex items-center gap-1 rounded-full bg-[#EEF5FC] px-3.5 py-1 text-[13px] font-medium text-[#1860C3] transition hover:bg-[#1860C3] hover:text-white"
                                >
                                    Nilai →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-[14px] text-gray-500">
                                Semua ujian sudah dinilai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
