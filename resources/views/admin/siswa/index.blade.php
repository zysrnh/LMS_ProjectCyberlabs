<x-admin-layout>
    <x-slot:title>Siswa</x-slot:title>

    <div
        x-data="{ showAddModal: {{ $errors->any() ? 'true' : 'false' }} }"
    >
        <div class="mb-4 flex items-center justify-between">
            <h1 class="text-[22px] font-semibold text-navy-900 sm:text-[24px]">Daftar Siswa</h1>
            @if (auth()->user()->isAdmin())
                <button
                    type="button"
                    @click="showAddModal = true"
                    class="inline-flex h-[40px] items-center gap-2 rounded-xl bg-[#1860C3] px-4 text-[13px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-[#3D80CB] hover:shadow-sm"
                >
                    + Tambah siswa
                </button>
            @endif
        </div>

        @php
            $filterKelasOpts = collect([['value' => '', 'label' => 'Semua kelas']])
                ->merge($kelasList->map(fn ($k) => ['value' => (string) $k->id, 'label' => ($k->paket?->nama ? $k->paket->nama . ' — ' : '') . $k->nama]))->all();
            $modalKelasOpts = $kelasList->map(fn ($k) => ['value' => (string) $k->id, 'label' => ($k->paket?->nama ? $k->paket->nama . ' — ' : '') . $k->nama])->all();
        @endphp
        <form method="GET" action="{{ route('admin.siswa.index') }}" class="mb-4 rounded-2xl border border-[#E5ECF6] bg-white p-3.5">
            <div class="flex flex-wrap items-end gap-3">
            <div class="w-full sm:w-56">
                <label for="kelas_id" class="mb-1.5 block text-[12px] font-medium text-gray-600">Kelas</label>
                <x-custom-select
                    name="kelas_id"
                    id="kelas_id"
                    placeholder="Semua kelas"
                    :options="$filterKelasOpts"
                    :value="$filters['kelas_id'] ?? ''"
                    @custom-select-changed="$el.closest('form').submit();"
                />
            </div>

            <div class="min-w-[200px] flex-1">
                <label for="q" class="mb-1.5 block text-[12px] font-medium text-gray-600">Cari siswa</label>
                <div class="flex gap-2">
                    <input
                        id="q"
                        type="text"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Nama siswa..."
                        class="h-[44px] w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-3.5 text-[14px] text-gray-900 placeholder:text-gray-400 transition duration-150 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                    >
                    <button
                        type="submit"
                        class="h-[44px] shrink-0 rounded-xl bg-[#EEF5FC] px-4 text-[13px] font-semibold text-[#1860C3] transition duration-150 hover:bg-[#1860C3] hover:text-white"
                    >
                        Cari
                    </button>
                </div>
            </div>
            </div>
        </form>

        <div class="overflow-x-auto rounded-2xl border border-[#E5ECF6] bg-white">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-[#E5ECF6] bg-[#F7F9FC] text-[12px] font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3">Nama</th>
                        <th class="px-4 py-3">Paket</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-5 py-3 text-right">Ujian dikerjakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5ECF6] text-[14px]">
                    @forelse ($siswaList as $siswa)
                        <tr class="h-[52px] transition duration-150 hover:bg-[#F7F9FC]">
                            <td class="px-5 py-2.5 font-medium text-gray-900">{{ $siswa->name }}</td>
                            <td class="px-4 py-2.5 text-gray-700">{{ $siswa->kelas?->paket?->nama ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-gray-700">{{ $siswa->kelas?->nama ?? '—' }}</td>
                            <td class="px-5 py-2.5 text-right tabular-nums">
                                <span class="inline-flex rounded-full bg-[#EEF5FC] px-2.5 py-0.5 text-[12px] font-semibold text-[#1860C3]">
                                    {{ $siswa->attempts_count }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-12 text-center text-[14px] text-gray-500">
                                Belum ada data siswa.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($siswaList->hasPages())
            <div class="mt-4">
                {{ $siswaList->links() }}
            </div>
        @endif

        {{-- Modal tambah siswa --}}
        <div
            x-show="showAddModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-navy-900/40 p-4"
            @click.self="showAddModal = false"
        >
            <div class="w-full max-w-[400px] rounded-lg bg-white p-6">
                <h2 class="mb-4 text-[18px] font-semibold text-navy-900">Tambah siswa</h2>

                <form method="POST" action="{{ route('admin.siswa.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="add_name" class="mb-1.5 block text-[13px] font-medium text-gray-900">Nama lengkap</label>
                        <input
                            id="add_name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            class="h-[44px] w-full rounded border {{ $errors->has('name') ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                        >
                        @error('name')
                            <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="add_kelas_id" class="mb-1.5 block text-[13px] font-medium text-gray-900">Kelas</label>
                        <x-custom-select
                            name="kelas_id"
                            id="add_kelas_id"
                            placeholder="Pilih kelas"
                            :options="$modalKelasOpts"
                            :value="old('kelas_id', '')"
                            :has-error="$errors->has('kelas_id')"
                        />
                        @error('kelas_id')
                            <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button
                            type="button"
                            @click="showAddModal = false"
                            class="h-[44px] rounded border border-gray-200 bg-white px-4 text-[14px] font-medium text-navy-900 transition duration-150 hover:bg-gray-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="h-[44px] rounded bg-navy-900 px-5 text-[14px] font-medium text-white transition duration-150 hover:bg-navy-800"
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>
