<x-admin-layout>
    <x-slot:title>Ujian & Soal</x-slot:title>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-[24px] font-semibold text-navy-900">Ujian & Soal</h1>
        @if ($ujianList->isNotEmpty())
            <button
                type="submit"
                form="form-urutan"
                class="h-[44px] rounded bg-navy-900 px-5 text-[14px] font-medium text-white transition duration-150 hover:bg-navy-800 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
            >
                Simpan urutan
            </button>
        @endif
    </div>

    @php
        $paketOpts = collect([['value' => '', 'label' => 'Semua paket']])
            ->merge($paketList->map(fn ($p) => ['value' => (string) $p->id, 'label' => $p->nama]))->all();
        $kelasOpts = collect([['value' => '', 'label' => 'Semua kelas']])
            ->merge($kelasList->map(fn ($k) => ['value' => (string) $k->id, 'label' => $k->nama]))->all();
        $mapelOpts = collect([['value' => '', 'label' => 'Semua mapel']])
            ->merge($mapelList->map(fn ($m) => ['value' => (string) $m->id, 'label' => $m->nama]))->all();
    @endphp
    <form method="GET" action="{{ route('admin.ujian.index') }}" class="mb-6 flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-44">
            <label for="paket_id" class="mb-1 block text-[13px] font-medium text-gray-900">Paket</label>
            <x-custom-select
                name="paket_id"
                id="paket_id"
                placeholder="Semua paket"
                :options="$paketOpts"
                :value="$filters['paket_id'] ?? ''"
                @custom-select-changed="const f = $el.closest('form'); f.kelas_id.value=''; f.mata_pelajaran_id.value=''; f.submit();"
            />
        </div>

        <div class="w-full sm:w-40">
            <label for="kelas_id" class="mb-1 block text-[13px] font-medium text-gray-900">Kelas</label>
            <x-custom-select
                name="kelas_id"
                id="kelas_id"
                placeholder="Semua kelas"
                :options="$kelasOpts"
                :value="$filters['kelas_id'] ?? ''"
                @custom-select-changed="const f = $el.closest('form'); f.mata_pelajaran_id.value=''; f.submit();"
            />
        </div>

        <div class="w-full sm:w-52">
            <label for="mata_pelajaran_id" class="mb-1 block text-[13px] font-medium text-gray-900">Mata pelajaran</label>
            <x-custom-select
                name="mata_pelajaran_id"
                id="mata_pelajaran_id"
                placeholder="Semua mapel"
                :options="$mapelOpts"
                :value="$filters['mata_pelajaran_id'] ?? ''"
                @custom-select-changed="$el.closest('form').submit();"
            />
        </div>
    </form>

    <form id="form-urutan" method="POST" action="{{ route('admin.ujian.urutan') }}">
        @csrf
        @method('PATCH')

        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-[13px] font-medium text-gray-500">
                        <th class="w-24 px-4 py-3">Urutan</th>
                        <th class="px-4 py-3">Paket</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Mata pelajaran</th>
                        <th class="px-4 py-3 text-right">PG</th>
                        <th class="px-4 py-3 text-right">Essay</th>
                        <th class="px-4 py-3 text-right">Durasi</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-[14px]">
                    @forelse ($ujianList as $ujian)
                        <tr class="h-[52px] transition duration-150 hover:bg-gray-50">
                            <td class="px-4 py-2">
                                <input
                                    type="number"
                                    name="urutan[{{ $ujian->id }}]"
                                    value="{{ old('urutan.'.$ujian->id, $ujian->urutan) }}"
                                    min="1"
                                    class="h-9 w-16 rounded border border-gray-200 bg-white px-2 text-center text-[14px] tabular-nums text-gray-900 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                                >
                            </td>
                            <td class="px-4 py-3 text-gray-900">{{ $ujian->paket->nama }}</td>
                            <td class="px-4 py-3 text-gray-900">{{ $ujian->kelas->nama }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $ujian->mataPelajaran->nama }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-900">{{ $ujian->pg_count }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-900">{{ $ujian->essay_count }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-500">{{ $ujian->durasi_menit }} mnt</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-2 text-[13px] text-gray-900">
                                    <span class="h-2 w-2 rounded-full {{ $ujian->is_active ? 'bg-success' : 'bg-gray-500' }}"></span>
                                    <span>{{ $ujian->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a
                                    href="{{ route('admin.ujian.show', $ujian) }}"
                                    class="text-[14px] font-medium text-indigo-600 transition duration-150 hover:underline focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                                >
                                    Lihat soal
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-12 text-center text-[14px] text-gray-500">
                                Belum ada data ujian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    @if ($ujianList->hasPages())
        <div class="mt-4">
            {{ $ujianList->links() }}
        </div>
    @endif
</x-admin-layout>
