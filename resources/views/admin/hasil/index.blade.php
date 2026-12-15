<x-admin-layout>
    <x-slot:title>Hasil ujian</x-slot:title>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-[24px] font-semibold text-navy-900">Hasil ujian</h1>
        <form method="POST" action="{{ route('admin.hasil.publishAll') }}">
            @csrf
            <input type="hidden" name="paket_id" value="{{ $filters['paket_id'] }}">
            <input type="hidden" name="kelas_id" value="{{ $filters['kelas_id'] }}">
            <input type="hidden" name="mata_pelajaran_id" value="{{ $filters['mata_pelajaran_id'] }}">
            <button
                type="submit"
                class="h-[44px] rounded bg-navy-900 px-5 text-[14px] font-medium text-white transition duration-150 hover:bg-navy-800 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
            >
                ACC tampilkan semua nilai selesai
            </button>
        </form>
    </div>

    {{-- Filter bar --}}
    <form method="GET" action="{{ route('admin.hasil.index') }}" class="mb-6 flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-44">
            <label for="paket_id" class="mb-1 block text-[13px] font-medium text-gray-900">Paket</label>
            <select
                id="paket_id"
                name="paket_id"
                onchange="this.form.kelas_id.value=''; this.form.mata_pelajaran_id.value=''; this.form.submit()"
                class="h-[44px] w-full rounded border border-gray-200 bg-white px-3 text-[14px] text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
            >
                <option value="">Semua paket</option>
                @foreach ($paketList as $paket)
                    <option value="{{ $paket->id }}" @selected($filters['paket_id'] == $paket->id)>
                        {{ $paket->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="w-full sm:w-40">
            <label for="kelas_id" class="mb-1 block text-[13px] font-medium text-gray-900">Kelas</label>
            <select
                id="kelas_id"
                name="kelas_id"
                onchange="this.form.mata_pelajaran_id.value=''; this.form.submit()"
                class="h-[44px] w-full rounded border border-gray-200 bg-white px-3 text-[14px] text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
            >
                <option value="">Semua kelas</option>
                @foreach ($kelasList as $kelas)
                    <option value="{{ $kelas->id }}" @selected($filters['kelas_id'] == $kelas->id)>
                        {{ $kelas->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="w-full sm:w-48">
            <label for="mata_pelajaran_id" class="mb-1 block text-[13px] font-medium text-gray-900">Mata pelajaran</label>
            <select
                id="mata_pelajaran_id"
                name="mata_pelajaran_id"
                onchange="this.form.submit()"
                class="h-[44px] w-full rounded border border-gray-200 bg-white px-3 text-[14px] text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
            >
                <option value="">Semua mapel</option>
                @foreach ($mapelList as $mapel)
                    <option value="{{ $mapel->id }}" @selected($filters['mata_pelajaran_id'] == $mapel->id)>
                        {{ $mapel->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="min-w-[200px] flex-1">
            <label for="q" class="mb-1 block text-[13px] font-medium text-gray-900">Cari siswa</label>
            <div class="flex gap-2">
                <input
                    id="q"
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Nama atau NIS"
                    class="h-[44px] w-full rounded border border-gray-200 bg-white px-3 text-[14px] text-gray-900 placeholder:text-gray-500 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                >
                <button
                    type="submit"
                    class="h-[44px] shrink-0 rounded border border-gray-200 bg-white px-4 text-[14px] font-medium text-navy-900 transition duration-150 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                >
                    Cari
                </button>
            </div>
        </div>
    </form>

    {{-- Tabel hasil --}}
    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-gray-200 bg-gray-50 text-[13px] font-medium text-gray-500">
                    <th class="px-4 py-3">Siswa</th>
                    <th class="px-4 py-3">Kelas</th>
                    <th class="px-4 py-3">Mata pelajaran</th>
                    <th class="px-4 py-3 text-right">PG</th>
                    <th class="px-4 py-3 text-right">Essay</th>
                    <th class="px-4 py-3 text-right">Nilai akhir</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-[14px]">
                @forelse ($attempts as $attempt)
                    <tr class="h-[52px] transition duration-150 hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $attempt->user->name }}</div>
                            @if ($attempt->user->nis)
                                <div class="text-[13px] text-gray-500 tabular-nums">{{ $attempt->user->nis }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-900">{{ $attempt->ujian->kelas->nama }}</td>
                        <td class="px-4 py-3 text-gray-900">{{ $attempt->ujian->mataPelajaran->nama }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-gray-900">
                            {{ $attempt->nilai_pg !== null ? number_format($attempt->nilai_pg, 1) : '—' }}
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums text-gray-900">
                            {{ $attempt->nilai_essay !== null ? number_format($attempt->nilai_essay, 1) : '—' }}
                        </td>
                        <td class="px-4 py-3 text-right font-medium tabular-nums text-navy-900">
                            {{ $attempt->nilai_akhir !== null ? number_format($attempt->nilai_akhir, 1) : '—' }}
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $statusMap = [
                                    'berlangsung' => ['label' => 'Berlangsung', 'dot' => 'bg-orange-500'],
                                    'menunggu_penilaian' => ['label' => 'Menunggu penilaian', 'dot' => 'bg-gray-500'],
                                    'selesai' => ['label' => 'Selesai', 'dot' => 'bg-success'],
                                ];
                                $st = $statusMap[$attempt->status] ?? ['label' => $attempt->status, 'dot' => 'bg-gray-500'];
                            @endphp
                            <span class="inline-flex items-center gap-2 text-[13px] text-gray-900">
                                <span class="h-2 w-2 rounded-full {{ $st['dot'] }}"></span>
                                <span>{{ $st['label'] }}</span>
                            </span>
                            @if ($attempt->is_published)
                                <span class="ml-1 text-[12px] text-success">· Terbit</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a
                                href="{{ route('admin.hasil.show', $attempt) }}"
                                class="text-[14px] font-medium text-indigo-600 transition duration-150 hover:underline focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                            >
                                Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-12 text-center text-[14px] text-gray-500">
                            Belum ada data hasil ujian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($attempts->hasPages())
        <div class="mt-4">
            {{ $attempts->links() }}
        </div>
    @endif
</x-admin-layout>
