<x-siswa-dashboard :siswa="$siswa" title="Nilai">
    <div class="mb-6">
        <h1 class="text-[24px] font-semibold text-navy-900">Nilai</h1>
        <p class="mt-1 text-[14px] text-gray-500">
            Nilai ditampilkan setelah disetujui oleh guru penilai.
        </p>
    </div>

    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-gray-200 bg-gray-50 text-[13px] font-medium text-gray-500">
                    <th class="px-4 py-3">Mata pelajaran</th>
                    <th class="px-4 py-3 text-right">PG</th>
                    <th class="px-4 py-3 text-right">Essay</th>
                    <th class="px-4 py-3 text-right">Nilai akhir</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-[14px]">
                @forelse ($attempts as $attempt)
                    <tr class="h-[52px] transition duration-150 hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium text-gray-900">
                            {{ $attempt->ujian->mataPelajaran->nama }}
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums text-gray-900">
                            {{ $attempt->is_published && $attempt->nilai_pg !== null ? number_format($attempt->nilai_pg, 1) : '—' }}
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums text-gray-900">
                            {{ $attempt->is_published && $attempt->nilai_essay !== null ? number_format($attempt->nilai_essay, 1) : '—' }}
                        </td>
                        <td class="px-4 py-3 text-right font-semibold tabular-nums text-navy-900">
                            {{ $attempt->is_published && $attempt->nilai_akhir !== null ? number_format($attempt->nilai_akhir, 1) : '—' }}
                        </td>
                        <td class="px-4 py-3">
                            @if ($attempt->is_published)
                                <span class="inline-flex items-center gap-2 text-[13px] text-gray-900">
                                    <span class="h-2 w-2 rounded-full bg-success"></span>
                                    <span>Diterbitkan</span>
                                </span>
                            @elseif ($attempt->status === 'berlangsung')
                                <span class="inline-flex items-center gap-2 text-[13px] text-gray-900">
                                    <span class="h-2 w-2 rounded-full bg-orange-500"></span>
                                    <span>Berlangsung</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-2 text-[13px] text-gray-500">
                                    <span class="h-2 w-2 rounded-full bg-gray-500"></span>
                                    <span>Menunggu ACC guru</span>
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-12 text-center text-[14px] text-gray-500">
                            Belum ada ujian yang dikerjakan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-siswa-dashboard>
