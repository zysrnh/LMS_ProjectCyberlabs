<x-admin-layout>
    <x-slot:title>Dashboard</x-slot:title>

    <div class="mb-6">
        <h1 class="text-[24px] font-semibold text-navy-900">Dashboard</h1>
    </div>

    {{-- Ringkasan angka --}}
    <div class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-lg border border-gray-200 bg-white p-5">
            <p class="text-[13px] text-gray-500">Paket & Kelas</p>
            <p class="mt-1 text-[24px] font-semibold tabular-nums text-navy-900">
                {{ $stats['paket'] }} <span class="text-[14px] font-normal text-gray-500">/ {{ $stats['kelas'] }} kelas</span>
            </p>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-5">
            <p class="text-[13px] text-gray-500">Ujian & Soal</p>
            <p class="mt-1 text-[24px] font-semibold tabular-nums text-navy-900">
                {{ $stats['ujian'] }} <span class="text-[14px] font-normal text-gray-500">/ {{ number_format($stats['soal']) }} soal</span>
            </p>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-5">
            <p class="text-[13px] text-gray-500">Siswa terdaftar</p>
            <p class="mt-1 text-[24px] font-semibold tabular-nums text-navy-900">
                {{ $stats['siswa'] }}
            </p>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-5">
            <p class="text-[13px] text-gray-500">Menunggu penilaian</p>
            <p class="mt-1 text-[24px] font-semibold tabular-nums {{ $stats['menunggu_penilaian'] > 0 ? 'text-orange-500' : 'text-navy-900' }}">
                {{ $stats['menunggu_penilaian'] }}
                <span class="text-[14px] font-normal text-gray-500">· {{ $stats['selesai'] }} selesai</span>
            </p>
        </div>
    </div>

    {{-- Daftar perlu penilaian --}}
    <div class="mb-3 flex items-center justify-between">
        <h2 class="text-[18px] font-semibold text-navy-900">Perlu penilaian</h2>
        <a
            href="{{ route('admin.hasil.index') }}"
            class="text-[14px] font-medium text-indigo-600 transition duration-150 hover:underline"
        >
            Lihat semua hasil
        </a>
    </div>

    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-gray-200 bg-gray-50 text-[13px] font-medium text-gray-500">
                    <th class="px-4 py-3">Siswa</th>
                    <th class="px-4 py-3">Kelas</th>
                    <th class="px-4 py-3">Mata pelajaran</th>
                    <th class="px-4 py-3 text-right">PG</th>
                    <th class="px-4 py-3 text-right"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-[14px]">
                @forelse ($perluPenilaian as $attempt)
                    <tr class="h-[52px] transition duration-150 hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $attempt->user->name }}</div>
                            @if ($attempt->user->nis)
                                <div class="text-[13px] tabular-nums text-gray-500">{{ $attempt->user->nis }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-900">{{ $attempt->ujian->kelas->nama }}</td>
                        <td class="px-4 py-3 text-gray-900">{{ $attempt->ujian->mataPelajaran->nama }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-gray-900">
                            {{ $attempt->nilai_pg !== null ? number_format($attempt->nilai_pg, 1) : '—' }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a
                                href="{{ route('admin.hasil.show', $attempt) }}"
                                class="text-[14px] font-medium text-indigo-600 transition duration-150 hover:underline"
                            >
                                Nilai essay
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-[14px] text-gray-500">
                            Semua ujian sudah dinilai.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
