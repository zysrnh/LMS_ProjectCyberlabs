<x-siswa-layout>
    <x-slot:title>Identitas Peserta</x-slot:title>

    @php
        $paketData = $paketList->map(fn ($p) => [
            'id' => $p->id,
            'nama' => $p->nama,
            'kelas' => $p->kelas->map(fn ($k) => [
                'id' => $k->id,
                'nama' => $k->nama,
            ])->values(),
        ])->values();

        $oldMode = old('mode', 'terdaftar');
        $oldPaketId = old('paket_id', '');
        $oldKelasId = old('kelas_id', '');
    @endphp

    <div class="mx-auto flex min-h-screen w-full max-w-exam flex-col justify-between p-4 sm:p-8">
        <header class="flex items-center justify-between pb-6">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-8 w-auto object-contain">
                <span class="text-[14px] font-semibold text-navy-900">PKBM CSBI</span>
            </div>
        </header>

        <main class="my-auto w-full py-6">
            <div
                class="mx-auto w-full max-w-[440px]"
                x-data='{
                    mode: @json($oldMode),
                    paketList: @json($paketData),
                    paketId: @json((string) $oldPaketId),
                    kelasId: @json((string) $oldKelasId),
                    get kelasOptions() {
                        const found = this.paketList.find(p => String(p.id) === String(this.paketId));
                        return found ? found.kelas : [];
                    },
                    onPaketChange() {
                        const valid = this.kelasOptions.some(k => String(k.id) === String(this.kelasId));
                        if (!valid) this.kelasId = "";
                    }
                }'
            >
                <h1 class="mb-2 text-[24px] font-semibold text-navy-900">Mulai ujian</h1>
                <p class="mb-5 text-[14px] text-gray-500">Pilih status peserta lalu isi identitas Anda.</p>

                {{-- Pilihan Sudah terdaftar vs Belum pernah ujian --}}
                <div class="mb-6 grid grid-cols-2 gap-2 rounded border border-gray-200 bg-gray-50 p-1">
                    <button
                        type="button"
                        @click="mode = 'terdaftar'"
                        class="h-[38px] rounded text-[13px] font-medium transition duration-150 focus:outline-none focus:ring-2 focus:ring-indigo-600"
                        :class="mode === 'terdaftar' ? 'bg-white text-navy-900 border border-gray-200' : 'text-gray-500 hover:text-navy-900'"
                    >
                        Sudah pernah ujian
                    </button>
                    <button
                        type="button"
                        @click="mode = 'baru'"
                        class="h-[38px] rounded text-[13px] font-medium transition duration-150 focus:outline-none focus:ring-2 focus:ring-indigo-600"
                        :class="mode === 'baru' ? 'bg-white text-navy-900 border border-gray-200' : 'text-gray-500 hover:text-navy-900'"
                    >
                        Belum pernah ujian
                    </button>
                </div>

                <form method="POST" action="{{ route('ujian.identitas.simpan') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="mode" :value="mode">

                    <div>
                        <label for="name" class="mb-1.5 block text-[13px] font-medium text-gray-900">Nama lengkap</label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name', $siswa?->name ?? '') }}"
                            required
                            autofocus
                            placeholder="Contoh: Budi Santoso"
                            class="h-[44px] w-full rounded border {{ $errors->has('name') ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] text-gray-900 placeholder:text-gray-500 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                        >
                        @error('name')
                            <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="nis" class="mb-1.5 block text-[13px] font-medium text-gray-900">NIS (kode unik)</label>
                        <input
                            id="nis"
                            type="text"
                            name="nis"
                            value="{{ old('nis', $siswa?->nis ?? '') }}"
                            required
                            placeholder="Contoh: 2026001"
                            class="h-[44px] w-full rounded border {{ $errors->has('nis') ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] tabular-nums text-gray-900 placeholder:text-gray-500 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                        >
                        @error('nis')
                            <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <template x-if="mode === 'baru'">
                        <div class="space-y-4">
                            <div>
                                <label for="paket_id" class="mb-1.5 block text-[13px] font-medium text-gray-900">Paket</label>
                                <select
                                    id="paket_id"
                                    name="paket_id"
                                    x-model="paketId"
                                    @change="onPaketChange()"
                                    required
                                    class="h-[44px] w-full rounded border {{ $errors->has('paket_id') ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                                >
                                    <option value="">Pilih paket</option>
                                    <template x-for="paket in paketList" :key="paket.id">
                                        <option :value="String(paket.id)" x-text="paket.nama" :selected="String(paket.id) === String(paketId)"></option>
                                    </template>
                                </select>
                                @error('paket_id')
                                    <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="kelas_id" class="mb-1.5 block text-[13px] font-medium text-gray-900">Kelas</label>
                                <select
                                    id="kelas_id"
                                    name="kelas_id"
                                    x-model="kelasId"
                                    :disabled="!paketId"
                                    required
                                    class="h-[44px] w-full rounded border {{ $errors->has('kelas_id') ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20 disabled:opacity-40"
                                >
                                    <option value="">Pilih kelas</option>
                                    <template x-for="k in kelasOptions" :key="k.id">
                                        <option :value="String(k.id)" x-text="k.nama" :selected="String(k.id) === String(kelasId)"></option>
                                    </template>
                                </select>
                                @error('kelas_id')
                                    <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </template>

                    <div class="pt-2">
                        <button
                            type="submit"
                            class="h-[44px] w-full rounded bg-navy-900 text-[14px] font-medium text-white transition duration-150 hover:bg-navy-800 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                        >
                            Lanjut
                        </button>
                    </div>
                </form>
            </div>
        </main>

        <footer class="pt-6 text-center text-[13px] text-gray-500">
            PKBM Citra Sarana Bahasa &amp; Informatika
        </footer>
    </div>
</x-siswa-layout>
