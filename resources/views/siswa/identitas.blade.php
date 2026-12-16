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

        $oldPaketId = old('paket_id', $siswa?->kelas?->paket_id ?? '');
        $oldKelasId = old('kelas_id', $siswa?->kelas_id ?? '');
    @endphp

    <div class="relative min-h-screen overflow-x-hidden bg-[#F7F9FC]">
        {{-- Dekorasi pastel flat --}}
        <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -left-16 -top-16 h-56 w-56 rounded-full bg-[#FFD6B3]/50"></div>
            <div class="absolute -right-20 top-10 h-64 w-64 rounded-full bg-[#71A9DB]/20"></div>
            <div class="absolute -bottom-20 left-12 h-52 w-52 rounded-full bg-[#71A9DB]/20"></div>
            <div class="absolute -bottom-16 -right-12 h-48 w-48 rounded-full bg-[#FFBF6B]/30"></div>

            <svg class="hidden sm:block absolute left-[12%] top-[28%] h-14 w-14" viewBox="0 0 64 64" fill="none">
                <circle cx="32" cy="32" r="14" fill="#FFD6B3"/>
                <ellipse cx="32" cy="32" rx="28" ry="9" transform="rotate(-18 32 32)" stroke="#3D80CB" stroke-width="3"/>
            </svg>
            <svg class="hidden sm:block absolute right-[14%] top-[24%] h-9 w-9 text-[#FFBF6B]" viewBox="0 0 36 36" fill="currentColor">
                <path d="M18 0L22.2 13.8L36 18L22.2 22.2L18 36L13.8 22.2L0 18L13.8 13.8L18 0Z"/>
            </svg>
            <svg class="hidden sm:block absolute right-[11%] bottom-[22%] h-12 w-12" viewBox="0 0 48 48" fill="none">
                <rect x="10" y="10" width="28" height="28" rx="8" transform="rotate(15 24 24)" fill="#71A9DB" fill-opacity="0.35"/>
                <circle cx="36" cy="14" r="5" fill="#FFBF6B"/>
            </svg>
        </div>

        <div class="relative z-10 mx-auto flex min-h-screen w-full flex-col items-center justify-between px-4 py-8 sm:px-8">
            <header class="flex items-center justify-center">
                <div class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-9 w-auto object-contain">
                    <span class="text-[16px] font-semibold tracking-tight text-[#1860C3]">PKBM CSBI</span>
                </div>
            </header>

            <main class="my-8 w-full max-w-[440px]">
                <div
                    class="rounded-2xl border border-[#E5ECF6] bg-white p-7 shadow-sm sm:p-9"
                    x-data='{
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
                    <div class="mb-6 text-center">
                        <span class="mb-2 inline-block rounded-full bg-[#EEF5FC] px-3 py-1 text-[12px] font-medium text-[#1860C3]">
                            Penilaian Akhir Semester
                        </span>
                        <h1 class="text-[24px] font-semibold text-navy-900">Mulai ujian</h1>
                        <p class="mt-1 text-[13px] text-gray-500">Masukkan nama lengkap, lalu pilih paket dan kelas Anda.</p>
                    </div>

                    <form method="POST" action="{{ route('ujian.identitas.simpan') }}" class="space-y-4">
                        @csrf

                        <div>
                            <label for="name" class="mb-1.5 block text-[13px] font-medium text-gray-700">Nama lengkap</label>
                            <input
                                id="name"
                                type="text"
                                name="name"
                                value="{{ old('name', $siswa?->name ?? '') }}"
                                required
                                autofocus
                                placeholder="Contoh: Budi Santoso"
                                class="h-[46px] w-full rounded-xl border {{ $errors->has('name') ? 'border-danger' : 'border-[#E5ECF6]' }} bg-[#F7F9FC] px-3.5 text-[15px] text-gray-900 placeholder:text-gray-400 transition duration-150 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                            >
                            @error('name')
                                <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="paket_id" class="mb-1.5 block text-[13px] font-medium text-gray-700">Paket</label>
                            <select
                                id="paket_id"
                                name="paket_id"
                                x-model="paketId"
                                @change="onPaketChange()"
                                required
                                class="h-[46px] w-full rounded-xl border {{ $errors->has('paket_id') ? 'border-danger' : 'border-[#E5ECF6]' }} bg-[#F7F9FC] px-3.5 text-[15px] text-gray-900 transition duration-150 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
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
                            <label for="kelas_id" class="mb-1.5 block text-[13px] font-medium text-gray-700">Kelas</label>
                            <select
                                id="kelas_id"
                                name="kelas_id"
                                x-model="kelasId"
                                :disabled="!paketId"
                                required
                                class="h-[46px] w-full rounded-xl border {{ $errors->has('kelas_id') ? 'border-danger' : 'border-[#E5ECF6]' }} bg-[#F7F9FC] px-3.5 text-[15px] text-gray-900 transition duration-150 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30 disabled:opacity-40"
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

                        <div class="pt-2">
                            <button
                                type="submit"
                                class="h-[46px] w-full rounded-xl bg-[#1860C3] text-[14px] font-semibold text-white transition duration-150 hover:bg-[#3D80CB] focus:outline-none focus:ring-2 focus:ring-[#71A9DB] focus:ring-offset-2"
                            >
                                Lanjut
                            </button>
                        </div>
                    </form>
                </div>
            </main>

            <footer class="text-center text-[12px] text-gray-500">
                &copy; {{ date('Y') }} PKBM Citra Sarana Bahasa &amp; Informatika
            </footer>
        </div>
    </div>
</x-siswa-layout>
