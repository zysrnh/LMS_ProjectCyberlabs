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
            <p class="my-5 text-gray-600">Pendaftaranmu sudah diterima. Admin CSBI akan memeriksa data sebelum mengaktifkan akun siswa.</p>
            @if (session('notification_sent') === true)
                <p class="mb-5 rounded-xl bg-blue-50 p-4 text-sm text-blue-800">Konfirmasi sudah dikirim ke email siswa atau wali. Kami akan mengirim kode aktivasi saat pendaftaran disetujui.</p>
            @elseif (session('notification_sent') === false)
                <p class="mb-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Email konfirmasi belum terkirim. Data sudah tersimpan dan tidak perlu dikirim ulang.</p>
            @endif
            <a href="{{ route('student.activate') }}" class="{{ $primary }}">Sudah punya kode? Aktifkan akun</a>
            <a href="{{ route('landing') }}" class="mt-4 block text-center text-sm font-semibold text-slate-600">Kembali ke beranda</a>
        @else
            <h1 class="text-2xl font-semibold">Pendaftaran siswa</h1>
            <p class="mb-6 mt-1 text-sm text-gray-600">Setelah admin menyetujui pendaftaran, kode aktivasi akan dikirim ke email siswa atau wali.</p>
            @php
                $options = $packages->mapWithKeys(fn ($item) => [$item->id => $item->kelas->map->only(['id', 'nama'])]);
            @endphp
            <form action="{{ route('register') }}" method="POST" class="grid gap-4 text-sm font-medium sm:grid-cols-2"
                x-init="$watch('paket', () => kelas = '')"
                x-data="{ paket: @js((string) old('paket_id', $data['paket_id'] ?? '')), kelas: @js((string) old('kelas_id', $data['kelas_id'] ?? '')), options: @js($options) }">
                @csrf
                @if ($errors->any())
                    <div class="rounded-xl bg-red-50 p-3 sm:col-span-2" role="alert"><x-input-error :messages="$errors->all()" /></div>
                @endif
                <label class="sm:col-span-2">Nama lengkap
                    <input class="{{ $field }}" name="name" autocomplete="name" maxlength="255" value="{{ old('name', $data['name'] ?? '') }}" required>
                </label>
                <label>Email aktif siswa atau wali
                    <input class="{{ $field }}" type="email" name="email" autocomplete="email" maxlength="255" value="{{ old('email') }}" required>
                </label>
                <label>Nomor WhatsApp siswa atau wali
                    <input class="{{ $field }}" type="tel" name="phone" autocomplete="tel" placeholder="08xxxxxxxxxx" value="{{ old('phone', $data['phone'] ?? '') }}" required>
                </label>
                <div class="registration-choice">
                    <label for="birth_date-trigger">Tanggal lahir</label>
                    <x-admin-calendar name="birth_date" label="Tanggal lahir" :birthday="true"
                        :max="now('Asia/Jakarta')->subDay()->toDateString()" :value="old('birth_date', $data['birth_date'] ?? '')"/>
                </div>
                <div class="registration-choice">
                    <label for="gender-trigger">Jenis kelamin</label>
                    <x-custom-select name="gender" placeholder="Pilih jenis kelamin" bg-class="bg-[#F7F9FC]"
                        :options="[['value' => 'Laki-laki', 'label' => 'Laki-laki'], ['value' => 'Perempuan', 'label' => 'Perempuan']]"
                        :value="old('gender', $data['gender'] ?? '')" :has-error="$errors->has('gender')"/>
                </div>
                <label class="sm:col-span-2">Alamat tempat tinggal
                    <textarea class="{{ $field }}" name="address" rows="2" maxlength="500" autocomplete="street-address" required>{{ old('address', $data['address'] ?? '') }}</textarea>
                </label>
                <div class="registration-choice">
                    <label for="paket_id-trigger">Paket</label>
                    <x-custom-select name="paket_id" placeholder="Pilih paket" bg-class="bg-[#F7F9FC]"
                        model-expr="paket" :options="$packages->map(fn ($package) => ['value' => $package->id, 'label' => $package->nama])->all()"
                        :has-error="$errors->has('paket_id')"/>
                </div>
                <div class="registration-choice">
                    <label for="kelas_id-trigger">Kelas</label>
                    <x-custom-select name="kelas_id" placeholder="Pilih kelas" bg-class="bg-[#F7F9FC]"
                        model-expr="kelas" disabled-expr="!paket" :has-error="$errors->has('kelas_id')"
                        options-expr="(options[paket] || []).map(item => ({ value: item.id, label: item.nama }))"/>
                </div>
                <button class="{{ $primary }} mt-2 sm:col-span-2">Ajukan pendaftaran</button>
            </form>
        @endif
    </div>
</x-guest-layout>
