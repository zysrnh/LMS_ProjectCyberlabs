<x-siswa-layout>
    <x-slot:title>Identitas Peserta</x-slot:title>

    <div class="mx-auto flex min-h-screen w-full max-w-exam flex-col justify-between p-4 sm:p-8">
        <header class="flex items-center justify-between pb-6">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-8 w-auto object-contain">
                <span class="text-[14px] font-semibold text-navy-900">PKBM CSBI</span>
            </div>
            <a href="{{ route('login') }}" class="text-[13px] text-gray-500 transition duration-150 hover:text-navy-900">
                Masuk Admin / Guru
            </a>
        </header>

        <main class="my-auto w-full py-6">
            <div class="mx-auto w-full max-w-[420px]">
                <h1 class="mb-2 text-[24px] font-semibold text-navy-900">Mulai ujian</h1>
                <p class="mb-6 text-[14px] text-gray-500">Masukkan nama lengkap dan NIS Anda yang terdaftar.</p>

                <form method="POST" action="{{ route('ujian.identitas.simpan') }}" class="space-y-4">
                    @csrf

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
                        <label for="nis" class="mb-1.5 block text-[13px] font-medium text-gray-900">NIS</label>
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
