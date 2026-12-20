<x-guest-layout>
    @php
        [$title, $hint, $button] = match ($step) {
            'activate' => ['Aktivasi akun', 'Masukkan data saat daftar dan kode yang dikirim setelah admin menyetujui pendaftaranmu.', 'Lanjut buat PIN'],
            'pin' => ['Buat PIN siswa', 'Pilih 6 angka yang sulit ditebak. Simpan PIN untuk masuk berikutnya.', 'Simpan PIN dan masuk'],
            default => ['Masuk siswa', 'Gunakan nama lengkap sesuai pendaftaran dan PIN 6 digit.', 'Masuk'],
        };
        $field = 'mt-1.5 block w-full rounded-xl border-[#D9E5F4] bg-[#F7F9FC] px-3 py-3 text-base font-normal text-gray-900 transition focus:border-[#1860C3] focus:ring-[#1860C3]';
    @endphp
    <x-slot:title>{{ $title }}</x-slot:title>
    <div class="animate-fade-up text-sm text-navy-900">
        <h1 class="text-center text-2xl font-semibold">{{ $title }}</h1>
        <p class="mb-5 mt-2 text-center leading-relaxed text-slate-600">{{ $hint }}</p>
        @if (session('status'))
            <p role="status" class="mb-4 rounded-xl bg-blue-50 p-3 text-blue-800">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert" class="mb-4 rounded-xl bg-red-50 p-3 text-red-700">{{ $errors->first() }}</p>
        @endif
        <form method="POST" action="{{ route('student.'.$step) }}" class="space-y-4 font-medium" x-data="{ visible: false }">
            @csrf
            @if ($step !== 'pin')
                <label class="block">Nama lengkap
                    <input class="{{ $field }}" name="name" value="{{ old('name') }}" autocomplete="username" maxlength="255" required>
                </label>
            @endif
            @if ($step === 'activate')
                <label class="block">Nomor WhatsApp siswa atau wali
                    <input class="{{ $field }}" name="phone" type="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" required>
                </label>
                <label class="block">Kode aktivasi dari email
                    <input class="{{ $field }} text-center tracking-widest" name="activation_code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" placeholder="6 digit" required>
                </label>
            @else
                @foreach ($step === 'pin' ? ['pin' => 'PIN baru', 'pin_confirmation' => 'Ulangi PIN'] : ['pin' => 'PIN siswa'] as $key => $label)
                    <label class="block">{{ $label }}
                        <input class="{{ $field }} text-center tracking-[0.45em]" type="password" :type="visible ? 'text' : 'password'" name="{{ $key }}" inputmode="numeric" autocomplete="{{ $step === 'pin' ? 'new-password' : 'current-password' }}" maxlength="6" pattern="[0-9]{6}" required>
                    </label>
                @endforeach
                <label class="flex items-center gap-2 text-slate-600"><input type="checkbox" x-model="visible" class="rounded border-blue-200 text-[#1860C3]">Tampilkan PIN</label>
            @endif
            <button type="submit" class="w-full rounded-xl bg-[#1860C3] px-4 py-3.5 font-semibold text-white transition hover:bg-[#104da1] motion-safe:active:scale-[.98]">{{ $button }}</button>
            @if ($step === 'activate')
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-slate-500">Berlaku 15 menit</span>
                    <button formaction="{{ route('student.resend') }}" formnovalidate class="py-2 font-semibold text-[#1860C3] hover:underline">Kirim ulang kode</button>
                </div>
            @endif
        </form>
        <div class="mt-5 space-y-3 text-center font-semibold text-[#1860C3]">
            @if ($step === 'login')
                <a class="block hover:underline" href="{{ route('student.activate') }}">Pertama kali masuk? Aktifkan akun</a>
                <a class="block hover:underline" href="{{ route('register') }}">Daftar siswa baru</a>
            @else
                <a class="block hover:underline" href="{{ route('student.login') }}">Sudah punya PIN? Masuk</a>
            @endif
        </div>
    </div>
</x-guest-layout>
