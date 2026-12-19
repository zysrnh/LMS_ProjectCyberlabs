<x-guest-layout>
    <x-slot:title>Pendaftaran siswa</x-slot:title>
    <x-slot:wide>1</x-slot:wide>
    @php
        $field = 'mt-1.5 block w-full rounded-xl border-[#D9E5F4] bg-[#F7F9FC] px-3 py-2.5 text-[15px] font-normal text-gray-900 focus:border-[#1860C3] focus:ring-[#1860C3]';
        $primary = 'inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-[#1860C3] px-4 py-3 font-semibold text-white hover:bg-[#104da1]';
    @endphp
    <div class="text-navy-900">
        @if (session('submitted'))
            <h1 class="text-2xl font-semibold">Menunggu persetujuan admin</h1>
            <p class="my-5 text-gray-600">Email sudah terverifikasi. Admin CSBI akan memeriksa data pendaftaranmu sebelum mengaktifkan akun siswa.</p>
            <a href="{{ route('landing') }}" class="{{ $primary }}">Kembali ke beranda</a>
        @elseif ($verify)
            <h1 class="text-2xl font-semibold">Verifikasi email</h1>
            <p class="my-3 text-gray-600">Masukkan kode 6 angka yang dikirim ke <strong class="break-all">{{ $data['email'] }}</strong>. Kode berlaku 10 menit.</p>
            <form action="{{ route('register.verify') }}" method="POST" class="space-y-4">
                @csrf
                <label class="block text-sm font-medium">Kode verifikasi
                    <input class="{{ $field }} text-center tracking-widest" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
                </label>
                <x-input-error :messages="$errors->all()" role="alert" />
                <button class="{{ $primary }}">Verifikasi dan ajukan pendaftaran</button>
            </form>
            <form action="{{ route('register.resend') }}" method="POST" class="mt-3 flex flex-wrap items-center justify-between text-sm font-semibold text-[#1860C3]">
                @csrf
                <a href="{{ route('register', ['edit' => 1]) }}" class="py-3">Ubah data</a>
                <button class="py-3">Kirim ulang kode</button>
            </form>
            <p class="text-sm text-gray-600">Periksa folder spam. Tunggu satu menit sebelum meminta kode baru.</p>
        @else
            <h1 class="text-2xl font-semibold">Pendaftaran siswa</h1>
            <p class="mb-6 mt-1 text-sm text-gray-600">Isi data diri, verifikasi email, lalu tunggu persetujuan admin CSBI.</p>
            @php
                $options = $packages->mapWithKeys(fn ($item) => [$item->id => $item->kelas->map->only(['id', 'nama'])]);
            @endphp
            <form action="{{ route('register') }}" method="POST" class="grid gap-4 text-sm font-medium sm:grid-cols-2"
                x-data="{ paket: @js((string) old('paket_id', $data['paket_id'] ?? '')), kelas: @js((string) old('kelas_id', $data['kelas_id'] ?? '')), options: @js($options) }">
                @csrf
                @if ($errors->any())
                    <div class="rounded-xl bg-red-50 p-3 sm:col-span-2" role="alert"><x-input-error :messages="$errors->all()" /></div>
                @endif
                <label class="sm:col-span-2">Nama lengkap
                    <input class="{{ $field }}" name="name" autocomplete="name" maxlength="255" value="{{ old('name', $data['name'] ?? '') }}" required>
                </label>
                <label>Email aktif
                    <input class="{{ $field }}" type="email" name="email" autocomplete="email" maxlength="255" value="{{ old('email', $data['email'] ?? '') }}" required>
                </label>
                <label>Nomor WhatsApp siswa atau wali
                    <input class="{{ $field }}" type="tel" name="phone" autocomplete="tel" placeholder="08xxxxxxxxxx" value="{{ old('phone', $data['phone'] ?? '') }}" required>
                </label>
                <label>Tanggal lahir
                    <input class="{{ $field }}" type="date" name="birth_date" autocomplete="bday" max="{{ now()->subDay()->toDateString() }}" value="{{ old('birth_date', $data['birth_date'] ?? '') }}" required>
                </label>
                <label>Jenis kelamin
                    <select class="{{ $field }}" name="gender" required>
                        <option value="">Pilih jenis kelamin</option>
                        @foreach (['Laki-laki', 'Perempuan'] as $gender)
                            <option @selected(old('gender', $data['gender'] ?? '') === $gender)>{{ $gender }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="sm:col-span-2">Alamat tempat tinggal
                    <textarea class="{{ $field }}" name="address" rows="2" maxlength="500" autocomplete="street-address" required>{{ old('address', $data['address'] ?? '') }}</textarea>
                </label>
                <label>Paket
                    <select class="{{ $field }}" name="paket_id" x-model="paket" @change="kelas = ''" required>
                        <option value="">Pilih paket</option>
                        @foreach ($packages as $package)
                            <option value="{{ $package->id }}">{{ $package->nama }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Kelas
                    <select class="{{ $field }}" name="kelas_id" x-model="kelas" :disabled="!paket" required>
                        <option value="">Pilih kelas</option>
                        <template x-for="item in options[paket] || []" :key="item.id">
                            <option :value="item.id" x-text="item.nama"></option>
                        </template>
                    </select>
                </label>
                <button class="{{ $primary }} mt-2 sm:col-span-2">Kirim kode verifikasi ke email</button>
            </form>
        @endif
    </div>
</x-guest-layout>
