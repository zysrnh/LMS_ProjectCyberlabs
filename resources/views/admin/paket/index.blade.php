<x-admin-layout>
    <x-slot:title>Paket & Kelas</x-slot:title>

    <div class="mb-6">
        <h1 class="text-[24px] font-semibold text-navy-900">Paket & Kelas</h1>
    </div>

    <div class="mb-8 grid gap-4 md:grid-cols-3">
        @forelse ($paketList as $paket)
            <div class="rounded-lg border border-gray-200 bg-white p-5">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-[18px] font-semibold text-navy-900">{{ $paket->nama }}</h2>
                    <span class="inline-flex items-center gap-1.5 text-[13px] text-gray-500">
                        <span class="h-2 w-2 rounded-full {{ $paket->is_active ? 'bg-success' : 'bg-gray-500' }}"></span>
                        {{ $paket->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <p class="mb-4 text-[13px] text-gray-500">
                    Tahun {{ $paket->tahun_ajaran ?? '—' }} · Semester {{ $paket->semester ?? '—' }}
                </p>

                <div class="divide-y divide-gray-200 border-t border-gray-200">
                    @forelse ($paket->kelas as $kelas)
                        <div class="flex items-center justify-between py-2.5 text-[14px]">
                            <a
                                href="{{ route('admin.ujian.index', ['paket_id' => $paket->id, 'kelas_id' => $kelas->id]) }}"
                                class="font-medium text-indigo-600 hover:underline"
                            >
                                {{ $kelas->nama }}
                            </a>
                            <span class="text-[13px] tabular-nums text-gray-500">
                                {{ $kelas->ujian_count }} ujian · {{ $kelas->siswa_count }} siswa
                            </span>
                        </div>
                    @empty
                        <p class="py-3 text-[13px] text-gray-500">Belum ada kelas.</p>
                    @endforelse
                </div>
            </div>
        @empty
            <div class="col-span-3 rounded-lg border border-gray-200 bg-white p-8 text-center text-[14px] text-gray-500">
                Belum ada data paket.
            </div>
        @endforelse
    </div>

    <div>
        <h2 class="mb-4 text-[18px] font-semibold text-navy-900">Mata pelajaran</h2>
        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-[13px] font-medium text-gray-500">
                        <th class="px-4 py-3">Mata pelajaran</th>
                        <th class="px-4 py-3 text-right">Jumlah ujian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-[14px]">
                    @forelse ($mapelList as $mapel)
                        <tr class="h-[52px] hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $mapel->nama }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-500">{{ $mapel->ujian_count }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-4 py-8 text-center text-[14px] text-gray-500">
                                Belum ada data mata pelajaran.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
