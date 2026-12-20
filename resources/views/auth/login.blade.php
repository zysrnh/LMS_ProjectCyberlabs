<x-guest-layout>
    <div class="mb-6 text-center">
        <h1 class="text-[24px] font-semibold text-navy-900">Masuk sebagai staf</h1>
        <p class="mt-1 text-[13px] text-gray-500">Untuk guru, admin, superadmin, dan pengawas.</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-xl border border-[#71A9DB]/40 bg-[#EEF5FC] px-3.5 py-2.5 text-[13px] text-[#1860C3]">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4" x-data="{ showPassword: false }">
        @csrf

        <div>
            <label for="email" class="mb-1.5 block text-[13px] font-medium text-gray-700">Email</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="username"
                placeholder="nama@csbi.sch.id"
                class="h-[46px] w-full rounded-xl border {{ $errors->has('email') ? 'border-danger' : 'border-[#E5ECF6]' }} bg-[#F7F9FC] px-3.5 text-[15px] text-gray-900 placeholder:text-gray-400 transition duration-150 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
            >
            @error('email')
                <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-[13px] font-medium text-gray-700">Kata sandi</label>
            <div class="relative">
                <input
                    id="password"
                    :type="showPassword ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi"
                    class="h-[46px] w-full rounded-xl border {{ $errors->has('password') ? 'border-danger' : 'border-[#E5ECF6]' }} bg-[#F7F9FC] pl-3.5 pr-11 text-[15px] text-gray-900 placeholder:text-gray-400 transition duration-150 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                >
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    class="absolute inset-y-0 right-0 flex items-center px-3.5 text-gray-400 hover:text-[#1860C3] focus:outline-none"
                    aria-label="Tampilkan atau sembunyikan kata sandi"
                >
                    <svg x-show="!showPassword" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <svg x-show="showPassword" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between pt-1">
            <label for="remember_me" class="inline-flex items-center gap-2 text-[13px] text-gray-500">
                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    class="h-4 w-4 rounded border-[#E5ECF6] text-[#1860C3] focus:ring-2 focus:ring-[#71A9DB]/40"
                >
                <span>Ingat saya</span>
            </label>
        </div>

        <button
            type="submit"
            class="mt-2 h-[46px] w-full rounded-xl bg-[#1860C3] text-[14px] font-semibold text-white transition duration-150 hover:-translate-y-0.5 hover:bg-[#3D80CB] hover:shadow-md active:translate-y-0 active:scale-[0.99] focus:outline-none focus:ring-2 focus:ring-[#71A9DB] focus:ring-offset-2"
        >
            Masuk
        </button>
    </form>
</x-guest-layout>
