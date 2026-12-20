<x-guest-layout>
    <x-slot:title>Lupa PIN siswa</x-slot:title>
    <div class="text-sm text-navy-900">
        <div class="mx-auto mb-4 grid h-12 w-12 place-items-center rounded-2xl bg-blue-50 text-[#1860C3]">
            <x-admin-icon name="lock" class="h-6 w-6"/>
        </div>
        @if (session('status'))
            <h1 class="text-center text-2xl font-semibold">Cek emailmu</h1>
            <p role="status" class="my-4 text-center leading-relaxed text-slate-600">{{ session('status') }}</p>
            <p class="rounded-xl bg-blue-50 p-3 text-center text-xs text-blue-900">Tautan berlaku 15 menit. Jika email belum masuk, tunggu satu menit lalu periksa kembali data pendaftaranmu.</p>
            <a href="{{ route('student.forgot') }}" class="mt-4 block text-center font-semibold text-[#1860C3]">Periksa data lagi</a>
        @else
            <h1 class="text-center text-2xl font-semibold">Lupa PIN?</h1>
            <p class="mb-5 mt-2 text-center leading-relaxed text-slate-600">Isi data saat mendaftar. Kami akan mengirim tautan untuk membuat PIN baru ke email siswa atau wali.</p>
            @if ($errors->any())
                <p role="alert" class="mb-4 rounded-xl bg-red-50 p-3 text-red-700">{{ $errors->first() }}</p>
            @endif
            <form method="POST" action="{{ route('student.forgot') }}" class="space-y-4 font-medium">
                @csrf
                <label class="block">Nama lengkap siswa
                    <input class="mt-1.5 block w-full rounded-xl border-[#D9E5F4] bg-[#F7F9FC] px-3 py-3 text-base font-normal" name="name" autocomplete="name" maxlength="255" value="{{ old('name') }}" required>
                </label>
                <label class="block">Email siswa atau wali
                    <input class="mt-1.5 block w-full rounded-xl border-[#D9E5F4] bg-[#F7F9FC] px-3 py-3 text-base font-normal" type="email" name="email" autocomplete="email" maxlength="255" value="{{ old('email') }}" required>
                </label>
                <button class="w-full rounded-xl bg-[#1860C3] px-4 py-3.5 font-semibold text-white transition hover:bg-[#104da1] motion-safe:active:scale-[.98]">Kirim tautan ke email</button>
            </form>
        @endif
        <a href="{{ route('student.login') }}" class="mt-5 block text-center font-semibold text-[#1860C3] hover:underline">Kembali ke halaman masuk</a>
    </div>
</x-guest-layout>
