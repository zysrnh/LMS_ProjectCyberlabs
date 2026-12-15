<x-admin-layout>
    <x-slot:title>Siswa</x-slot:title>

    <div
        x-data="{ showAddModal: {{ $errors->any() ? 'true' : 'false' }} }"
    >
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-[24px] font-semibold text-navy-900">Siswa</h1>
            <button
                type="button"
                @click="showAddModal = true"
                class="h-[44px] rounded bg-navy-900 px-5 text-[14px] font-medium text-white transition duration-150 hover:bg-navy-800 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
            >
                Tambah siswa
            </button>
        </div>

        <form method="GET" action="{{ route('admin.siswa.index') }}" class="mb-6 flex flex-wrap items-end gap-3">
            <div class="w-full sm:w-52">
                <label for="kelas_id" class="mb-1 block text-[13px] font-medium text-gray-900">Kelas</label>
                <select
                    id="kelas_id"
                    name="kelas_id"
                    onchange="this.form.submit()"
                    class="h-[44px] w-full rounded border border-gray-200 bg-white px-3 text-[14px] text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                >
                    <option value="">Semua kelas</option>
                    @foreach ($kelasList as $kelas)
                        <option value="{{ $kelas->id }}" @selected($filters['kelas_id'] == $kelas->id)>
                            {{ $kelas->paket?->nama }} — {{ $kelas->nama }}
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

        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50 text-[13px] font-medium text-gray-500">
                        <th class="px-4 py-3">NIS</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Paket</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3 text-right">Ujian dikerjakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-[14px]">
                    @forelse ($siswaList as $siswa)
                        <tr class="h-[52px] transition duration-150 hover:bg-gray-50">
                            <td class="px-4 py-3 tabular-nums text-gray-500">{{ $siswa->nis ?? '—' }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $siswa->name }}</td>
                            <td class="px-4 py-3 text-gray-900">{{ $siswa->kelas?->paket?->nama ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-900">{{ $siswa->kelas?->nama ?? '—' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-900">{{ $siswa->attempts_count }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center text-[14px] text-gray-500">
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
                        <label for="add_nis" class="mb-1.5 block text-[13px] font-medium text-gray-900">NIS (kode unik)</label>
                        <input
                            id="add_nis"
                            type="text"
                            name="nis"
                            value="{{ old('nis') }}"
                            required
                            class="h-[44px] w-full rounded border {{ $errors->has('nis') ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] tabular-nums text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                        >
                        @error('nis')
                            <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="add_kelas_id" class="mb-1.5 block text-[13px] font-medium text-gray-900">Kelas</label>
                        <select
                            id="add_kelas_id"
                            name="kelas_id"
                            required
                            class="h-[44px] w-full rounded border {{ $errors->has('kelas_id') ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                        >
                            <option value="">Pilih kelas</option>
                            @foreach ($kelasList as $kelas)
                                <option value="{{ $kelas->id }}" @selected(old('kelas_id') == $kelas->id)>
                                    {{ $kelas->paket?->nama }} — {{ $kelas->nama }}
                                </option>
                            @endforeach
                        </select>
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
