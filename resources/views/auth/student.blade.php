<x-guest-layout>
    @php
        [$title, $hint, $button] = match ($step) {
            'activate' => ['Aktifkan akunmu', 'Masukkan kode dari email CSBI, lalu buat PIN untuk masuk.', 'Lanjut buat PIN'],
            'pin' => isset($resetUrl) ? ['Buat PIN baru', 'Pilih 6 angka yang berbeda dari PIN sebelumnya.', 'Simpan PIN baru'] : ['Buat PIN siswa', 'Pilih 6 angka yang sulit ditebak. Simpan PIN untuk masuk berikutnya.', 'Simpan PIN dan masuk'],
            default => ['Selamat datang!', 'Masuk dengan nama lengkap atau email dan PIN 6 digitmu.', 'Masuk'],
        };
        $field = 'mt-1.5 block w-full rounded-xl border-[#D9E5F4] bg-[#F7F9FC] px-3 py-3 text-base font-normal text-gray-900 transition focus:border-[#1860C3] focus:ring-[#1860C3]';
    @endphp
    <x-slot:title>{{ $title }}</x-slot:title>
    <div class="text-sm text-navy-900" x-data="{ help: @js(old('help') === '1' && $step === 'activate') }">
        @if ($step !== 'login' && !isset($resetUrl))
            <div class="mb-4 flex items-center justify-center gap-2 text-xs font-semibold" aria-label="Tahap aktivasi">
                @foreach (['activate' => 'Verifikasi', 'pin' => 'Buat PIN'] as $key => $label)
                    @if ($loop->last)<span aria-hidden="true" class="h-px w-8 bg-blue-200"></span>@endif
                    <span @if ($step === $key) aria-current="step" @endif class="flex items-center gap-1.5 {{ $step === $key ? 'text-[#1860C3]' : 'text-slate-500' }}">
                        <span class="grid h-6 w-6 place-items-center rounded-full {{ $step === $key ? 'bg-[#1860C3] text-white' : 'bg-slate-100' }}">{{ $loop->iteration }}</span>
                        {{ $label }}
                    </span>
                @endforeach
            </div>
        @endif
        <h1 class="text-center text-2xl font-semibold"><span x-show="!help">{{ $title }}</span><span x-cloak x-show="help">Minta bantuan admin</span></h1>
        <p class="mb-5 mt-2 text-center leading-relaxed text-slate-600"><span x-show="!help">{{ $hint }}</span><span x-cloak x-show="help">Isi data saat daftar. Admin CSBI akan memeriksa permintaanmu dan mengirim kode baru lewat email.</span></p>
        @if (session('status'))
            <p role="status" class="mb-4 rounded-xl bg-blue-50 p-3 text-blue-800">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert" class="mb-4 rounded-xl bg-red-50 p-3 text-red-700">{{ $errors->first() }}</p>
        @endif
        <form method="POST" action="{{ $resetUrl ?? route('student.'.$step) }}" @if ($step === 'activate') :action="help ? '{{ route('student.resend') }}' : '{{ route('student.activate') }}'" @endif class="space-y-4 font-medium" x-data="{ visible: false }">
            @csrf
            @if ($step !== 'pin')
                <label class="block" @if ($step === 'activate') x-cloak x-show="help" @endif>{{ $step === 'login' ? 'Nama lengkap atau email' : 'Nama lengkap' }}
                    <input class="{{ $field }}" name="name" @if ($step === 'activate') :disabled="!help" @endif placeholder="{{ $step === 'login' ? 'Nama lengkap atau email' : 'Nama lengkap saat daftar' }}" value="{{ old('name') }}" autocomplete="username" maxlength="255" required>
                </label>
            @endif
            @if ($step === 'activate')
                <label class="block" x-cloak x-show="help">Nomor WhatsApp siswa atau wali
                    <input class="{{ $field }}" name="phone" :disabled="!help" type="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" required>
                </label>
                <input type="hidden" name="help" :value="help ? '1' : '0'">
                <label class="block" x-show="!help" x-transition.opacity.duration.150ms>Kode dari email <span class="float-right text-xs font-normal text-slate-500">Berlaku 15 menit</span>
                    <input class="{{ $field }} text-center tracking-widest" name="activation_code" :disabled="help" inputmode="numeric" autocomplete="one-time-code" maxlength="20" pattern="[0-9 \-]{12,20}" placeholder="12 angka" required>
                </label>
            @else
                @foreach ($step === 'pin' ? ['pin' => 'PIN baru', 'pin_confirmation' => 'Ulangi PIN'] : ['pin' => 'PIN siswa'] as $key => $label)
                    <label class="block">{{ $label }}
                        <input class="{{ $field }} text-center tracking-[0.45em]" type="password" :type="visible ? 'text' : 'password'" name="{{ $key }}" inputmode="numeric" autocomplete="{{ $step === 'pin' ? 'new-password' : 'current-password' }}" maxlength="6" pattern="[0-9]{6}" required>
                    </label>
                @endforeach
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="flex items-center gap-2 text-slate-600"><input type="checkbox" x-model="visible" class="rounded border-blue-200 text-[#1860C3]">Tampilkan PIN</label>
                    @if ($step === 'login')
                        <a class="font-semibold text-[#1860C3] transition hover:underline" href="{{ route('student.forgot') }}">Lupa PIN?</a>
                    @endif
                </div>
            @endif
            <button type="submit" class="{{ $step === 'login' ? 'ui-login-button flex items-center justify-center gap-2' : '' }} w-full rounded-xl bg-[#1860C3] px-4 py-3.5 font-semibold text-white transition hover:bg-[#104da1] motion-safe:active:scale-[.98]">
                @if ($step === 'login') <x-ui-icon name="action-login"/> @endif
                <span x-show="!help">{{ $button }}</span>
                <span x-show="help" x-cloak>Kirim permintaan ke admin</span>
            </button>
            @if ($step === 'activate')
                <div class="text-center">
                    <button type="button" @click="help = !help" class="min-h-11 rounded-xl px-2 text-[#1860C3] transition hover:bg-blue-50 motion-safe:active:scale-[.98]">
                        <span x-show="!help"><span class="font-normal text-slate-600">Belum dapat kode?</span> Minta bantuan admin</span>
                        <span x-cloak x-show="help">Sudah dapat kode? Kembali ke aktivasi</span>
                    </button>
                </div>
            @endif
        </form>
        <div class="mt-4 border-t border-slate-100 pt-4 text-center text-slate-600">
            @if ($step === 'login')
                <a class="flex items-center gap-3 rounded-xl bg-blue-50 p-3 text-left transition hover:bg-blue-100 motion-safe:active:scale-[.98]" href="{{ route('student.activate') }}">
                    <x-admin-icon name="siswa" class="h-6 w-6 text-[#1860C3]"/>
                    <span class="flex-1"><strong class="block font-semibold text-[#1860C3]">Pertama kali masuk?</strong><span class="text-xs">Aktifkan akun dan buat PIN</span></span>
                    <x-admin-icon name="next" class="text-[#1860C3]"/>
                </a>
                <p class="mt-4">Belum punya akun? <a class="font-semibold text-[#1860C3] hover:underline" href="{{ route('register') }}">Daftar siswa</a></p>
            @else
                Sudah punya PIN? <a class="font-semibold text-[#1860C3] hover:underline" href="{{ route('student.login') }}">Masuk</a>
            @endif
        </div>
    </div>
</x-guest-layout>
