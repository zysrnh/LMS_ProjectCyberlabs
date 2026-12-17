<x-admin-layout>
    <x-slot:title>Profil Akun</x-slot:title>

    <div class="mb-4">
        <h1 class="text-[22px] font-semibold text-navy-900 sm:text-[24px]">Profil Akun</h1>
        <p class="mt-0.5 text-[13px] text-gray-500">
            Ubah nama tampilan, alamat email, atau password akun Anda.
        </p>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        {{-- Card Informasi Akun --}}
        <div class="rounded-2xl border border-[#E5ECF6] bg-white p-5 sm:p-6">
            <h2 class="text-[16px] font-semibold text-navy-900">Informasi Akun</h2>
            <p class="mt-0.5 text-[12.5px] text-gray-500">Perbarui nama dan email yang dipakai untuk login.</p>

            <form method="POST" action="{{ route('profile.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="name" class="mb-1.5 block text-[13px] font-medium text-gray-700">Nama / Username</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $user->name) }}"
                        required
                        class="h-[42px] w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-3.5 text-[14px] text-gray-900 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                    >
                    @error('name')
                        <p class="mt-1 text-[12px] text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-[13px] font-medium text-gray-700">Email Login</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', $user->email) }}"
                        required
                        placeholder="nama@csbiindonesia.com"
                        class="h-[42px] w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-3.5 text-[14px] text-gray-900 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                    >
                    @error('email')
                        <p class="mt-1 text-[12px] text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <button
                        type="submit"
                        class="inline-flex h-[40px] items-center rounded-xl bg-[#1860C3] px-5 text-[13px] font-semibold text-white transition hover:bg-[#3D80CB]"
                    >
                        Simpan Profil
                    </button>
                    @if (session('status') === 'profile-updated')
                        <span class="text-[12.5px] font-medium text-success">Profil tersimpan!</span>
                    @endif
                </div>
            </form>
        </div>

        {{-- Card Ganti Password --}}
        <div class="rounded-2xl border border-[#E5ECF6] bg-white p-5 sm:p-6">
            <h2 class="text-[16px] font-semibold text-navy-900">Ganti Password</h2>
            <p class="mt-0.5 text-[12.5px] text-gray-500">Gunakan password baru minimal 8 karakter.</p>

            <form method="POST" action="{{ route('password.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="update_password_current_password" class="mb-1.5 block text-[13px] font-medium text-gray-700">Password Saat Ini</label>
                    <input
                        id="update_password_current_password"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="h-[42px] w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-3.5 text-[14px] text-gray-900 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                    >
                    @if ($errors->updatePassword->has('current_password'))
                        <p class="mt-1 text-[12px] text-danger">{{ $errors->updatePassword->first('current_password') }}</p>
                    @endif
                </div>

                <div>
                    <label for="update_password_password" class="mb-1.5 block text-[13px] font-medium text-gray-700">Password Baru</label>
                    <input
                        id="update_password_password"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        required
                        class="h-[42px] w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-3.5 text-[14px] text-gray-900 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                    >
                    @if ($errors->updatePassword->has('password'))
                        <p class="mt-1 text-[12px] text-danger">{{ $errors->updatePassword->first('password') }}</p>
                    @endif
                </div>

                <div>
                    <label for="update_password_password_confirmation" class="mb-1.5 block text-[13px] font-medium text-gray-700">Konfirmasi Password Baru</label>
                    <input
                        id="update_password_password_confirmation"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        required
                        class="h-[42px] w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-3.5 text-[14px] text-gray-900 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                    >
                    @if ($errors->updatePassword->has('password_confirmation'))
                        <p class="mt-1 text-[12px] text-danger">{{ $errors->updatePassword->first('password_confirmation') }}</p>
                    @endif
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <button
                        type="submit"
                        class="inline-flex h-[40px] items-center rounded-xl bg-[#1860C3] px-5 text-[13px] font-semibold text-white transition hover:bg-[#3D80CB]"
                    >
                        Simpan Password
                    </button>
                    @if (session('status') === 'password-updated')
                        <span class="text-[12.5px] font-medium text-success">Password diperbarui!</span>
                    @endif
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
