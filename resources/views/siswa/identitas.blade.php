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

        $pilihan = $paketList->firstWhere('nama', request()->query('paket'));
        $oldPaketId = old('paket_id', $pilihan?->id ?? $siswa?->kelas?->paket_id ?? '');
        $oldKelasId = old('kelas_id', $oldPaketId == $siswa?->kelas?->paket_id ? $siswa?->kelas_id : '');
    @endphp

    <div
        x-data="{ mx: 0, my: 0 }"
        @mousemove.window="mx = ($event.clientX / window.innerWidth - 0.5) * 26; my = ($event.clientY / window.innerHeight - 0.5) * 26"
        class="relative min-h-screen overflow-x-hidden bg-[#F7F9FC]"
    >
        {{-- Dekorasi pastel flat + gerak interaktif --}}
        <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
            <div
                class="absolute -left-16 -top-16 h-60 w-60 rounded-full bg-[#FFD6B3]/55 transition-transform duration-500 ease-out"
                :style="`transform: translate3d(${mx * 0.4}px, ${my * 0.4}px, 0)`"
            ></div>
            <div
                class="absolute -right-20 top-8 h-72 w-72 rounded-full bg-[#71A9DB]/25 transition-transform duration-500 ease-out"
                :style="`transform: translate3d(${-mx * 0.5}px, ${my * 0.5}px, 0)`"
            ></div>
            <div
                class="absolute -bottom-20 left-10 h-60 w-60 rounded-full bg-[#71A9DB]/20 transition-transform duration-500 ease-out"
                :style="`transform: translate3d(${mx * 0.35}px, ${-my * 0.35}px, 0)`"
            ></div>
            <div
                class="absolute -bottom-16 -right-12 h-56 w-56 rounded-full bg-[#FFBF6B]/30 transition-transform duration-500 ease-out"
                :style="`transform: translate3d(${-mx * 0.4}px, ${-my * 0.4}px, 0)`"
            ></div>

            {{-- Kiri atas: Planet pastel --}}
            <div
                class="hidden md:block absolute left-[14%] top-[24%] transition-transform duration-300 ease-out"
                :style="`transform: translate3d(${mx * 0.8}px, ${my * 0.8}px, 0)`"
            >
                <svg class="h-16 w-16 animate-float-slow" viewBox="0 0 64 64" fill="none">
                    <circle cx="32" cy="32" r="15" fill="#FFD6B3"/>
                    <ellipse cx="32" cy="32" rx="28" ry="9" transform="rotate(-18 32 32)" stroke="#3D80CB" stroke-width="3"/>
                </svg>
            </div>

            {{-- Kiri bawah: Buku bertumpuk --}}
            <div
                class="hidden lg:block absolute left-[16%] bottom-[22%] transition-transform duration-300 ease-out"
                :style="`transform: translate3d(${-mx * 0.7}px, ${my * 0.7}px, 0)`"
            >
                <svg class="h-20 w-24 animate-float-reverse" viewBox="0 0 110 90" fill="none">
                    <rect x="10" y="54" width="84" height="18" rx="5" fill="#1860C3"/>
                    <rect x="16" y="58" width="72" height="10" rx="3" fill="#71A9DB"/>
                    <rect x="18" y="34" width="80" height="18" rx="5" fill="#FFBF6B"/>
                    <rect x="24" y="38" width="68" height="10" rx="3" fill="#FFD6B3"/>
                    <circle cx="88" cy="18" r="6" fill="#71A9DB"/>
                </svg>
            </div>

            {{-- Kanan atas: Bintang berkilau --}}
            <div
                class="hidden md:block absolute right-[16%] top-[22%] transition-transform duration-300 ease-out"
                :style="`transform: translate3d(${-mx * 0.9}px, ${my * 0.9}px, 0)`"
            >
                <svg class="h-10 w-10 animate-twinkle text-[#FFBF6B]" viewBox="0 0 36 36" fill="currentColor">
                    <path d="M18 0L22.2 13.8L36 18L22.2 22.2L18 36L13.8 22.2L0 18L13.8 13.8L18 0Z"/>
                </svg>
            </div>

            {{-- Kanan bawah: Kartu catatan --}}
            <div
                class="hidden lg:block absolute right-[15%] bottom-[22%] transition-transform duration-300 ease-out"
                :style="`transform: translate3d(${mx * 0.75}px, ${-my * 0.75}px, 0)`"
            >
                <svg class="h-16 w-20 animate-float-slow" viewBox="0 0 80 64" fill="none">
                    <rect x="12" y="14" width="44" height="36" rx="10" transform="rotate(-10 34 32)" fill="#EEF5FC" stroke="#71A9DB" stroke-width="2.5"/>
                    <rect x="22" y="24" width="24" height="4" rx="2" transform="rotate(-10 34 26)" fill="#3D80CB"/>
                    <rect x="24" y="33" width="16" height="4" rx="2" transform="rotate(-10 32 35)" fill="#71A9DB"/>
                    <circle cx="60" cy="16" r="6" fill="#FFBF6B"/>
                </svg>
            </div>
        </div>

        <div class="relative z-10 mx-auto flex min-h-screen w-full flex-col items-center justify-center gap-6 px-4 py-8 sm:px-8">
            <header class="animate-fade-up flex items-center justify-center transition-transform duration-200 hover:scale-105">
                <a href="{{ route('landing') }}" aria-label="Kembali ke beranda CSBI">
                    <img src="{{ asset('images/logo-csbi.png') }}" alt="CSBI" class="h-16 w-auto object-contain sm:h-[72px]">
                </a>
            </header>

            <main class="animate-fade-up relative z-20 w-full max-w-[440px]">
                <div
                    class="rounded-2xl border border-[#E5ECF6] bg-white p-7 shadow-sm transition-shadow duration-200 hover:shadow-md sm:p-9"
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
                        <h1 class="text-[24px] font-semibold text-navy-900">Mulai ujian</h1>
                        <p class="mt-1 text-[13px] text-gray-500">Masukkan nama lengkap, lalu pilih paket dan kelas Anda.</p>
                    </div>

                    <a class="mb-4 block text-center text-sm font-semibold text-[#1860C3] hover:underline" href="{{ route('student.login') }}">Sudah terdaftar? Masuk dengan PIN</a>
                    <form method="POST"  action="{{ route('ujian.identitas.simpan') }}" class="space-y-4">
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
                            <x-custom-select
                                name="paket_id"
                                id="paket_id"
                                placeholder="Pilih paket"
                                :searchable="false"
                                :has-error="$errors->has('paket_id')"
                                bg-class="bg-[#F7F9FC]"
                                model-expr="paketId"
                                options-expr="paketList.map(p => ({ value: String(p.id), label: p.nama }))"
                                @custom-select-changed="onPaketChange()"
                            />
                            @error('paket_id')
                                <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="kelas_id" class="mb-1.5 block text-[13px] font-medium text-gray-700">Kelas</label>
                            <x-custom-select
                                name="kelas_id"
                                id="kelas_id"
                                placeholder="Pilih kelas"
                                :searchable="false"
                                :has-error="$errors->has('kelas_id')"
                                bg-class="bg-[#F7F9FC]"
                                model-expr="kelasId"
                                disabled-expr="!paketId"
                                options-expr="kelasOptions.map(k => ({ value: String(k.id), label: k.nama }))"
                            />
                            @error('kelas_id')
                                <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="pt-2">
                            <button
                                type="submit"
                                class="h-[46px] w-full rounded-xl bg-[#1860C3] text-[14px] font-semibold text-white transition duration-150 hover:-translate-y-0.5 hover:bg-[#3D80CB] hover:shadow-md active:translate-y-0 active:scale-[0.99] focus:outline-none focus:ring-2 focus:ring-[#71A9DB] focus:ring-offset-2"
                            >
                                Lanjut
                            </button>
                        </div>
                    </form>
                </div>
            </main>

            <footer class="relative z-0 text-center text-[12px] text-gray-500">
                Copyright &copy; {{ date('Y') }} CSBI Indonesia | Developed by <a href="https://cyberlabs.co.id" target="_blank" rel="noopener noreferrer" class="font-medium text-[#1860C3] hover:underline">CyberLabs</a>
            </footer>
        </div>
    </div>
</x-siswa-layout>
