<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationCode;
use App\Models\Paket;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RegisteredUserController extends Controller
{
    public function create(Request $request): View
    {
        $pending = $request->session()->get('registration');
        $data = $pending ? Crypt::decrypt($pending['data']) : [];

        return view('auth.register', [
            'data' => $data,
            'verify' => $pending && ! $request->boolean('edit'),
            'packages' => Paket::where('is_active', true)->with('kelas:id,nama,paket_id')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => $request->string('name')->squish()->toString(),
            'email' => $request->string('email')->lower()->trim()->toString(),
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'regex:/^\+?[0-9]{9,15}$/'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before:today'],
            'gender' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'address' => ['required', 'string', 'max:500'],
            'paket_id' => ['required', 'integer', Rule::exists('paket', 'id')->where('is_active', true)],
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')->where('paket_id', $request->integer('paket_id'))],
        ], [
            'phone.regex' => 'Masukkan 9–15 digit nomor WhatsApp tanpa spasi.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'kelas_id.exists' => 'Pilih kelas sesuai paket.',
            'paket_id.exists' => 'Pilih paket yang aktif.',
            'email.email' => 'Periksa kembali alamat email.',
            'required' => 'Kolom ini wajib diisi.',
        ]);

        return $this->sendCode($request, $data);
    }

    public function resend(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('registration');

        return $pending ? $this->sendCode($request, Crypt::decrypt($pending['data'])) : to_route('register');
    }

    private function sendCode(Request $request, array $data): RedirectResponse
    {
        if (in_array(config('mail.default'), ['log', 'array'], true) && ! app()->runningUnitTests()) {
            return back()->withInput()->withErrors(['email' => 'Pengiriman email belum aktif. Hubungi admin CSBI.']);
        }

        $key = 'registration:'.hash('sha256', $data['email']);
        if (RateLimiter::tooManyAttempts($key, 1) || RateLimiter::tooManyAttempts($key.':hour', 5)) {
            return back()->withInput()->withErrors(['email' => 'Batas pengiriman tercapai. Coba lagi nanti.']);
        }

        RateLimiter::hit($key, 60);
        RateLimiter::hit($key.':hour', 3600);
        $code = (string) random_int(100000, 999999);
        try {
            Mail::to($data['email'])->send(new RegistrationCode($code));
        } catch (TransportExceptionInterface) {
            return back()->withInput()->withErrors(['email' => 'Kode belum terkirim. Coba lagi nanti atau hubungi admin.']);
        }

        $request->session()->put('registration', [
            'data' => Crypt::encrypt($data),
            'hash' => Hash::make($code),
            'expires' => now()->addMinutes(10)->timestamp,
            'attempts' => 0,
        ]);

        return to_route('register');
    }

    public function verify(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('registration');
        if (! $pending || now()->timestamp >= $pending['expires'] || $pending['attempts'] >= 5) {
            return to_route('register')->withErrors(['code' => 'Kode tidak berlaku. Minta kode baru.']);
        }

        $request->validate(['code' => ['required', 'digits:6']], ['code.*' => 'Masukkan 6 angka kode verifikasi.']);
        if (! Hash::check((string) $request->input('code'), $pending['hash'])) {
            $request->session()->increment('registration.attempts');

            return to_route('register')->withErrors(['code' => 'Kode salah. Periksa email atau minta kode baru.']);
        }

        $data = Crypt::decrypt($pending['data']);
        $request->session()->forget('registration');
        if (! Paket::whereKey($data['paket_id'])->where('is_active', true)
            ->whereHas('kelas', fn ($query) => $query->whereKey($data['kelas_id']))->exists()) {
            throw ValidationException::withMessages(['kelas_id' => 'Kelas sudah tidak tersedia. Silakan daftar ulang.']);
        }

        if (User::where('email', $data['email'])->exists() ||
            User::where('role', 'siswa')->where('kelas_id', $data['kelas_id'])
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])->exists()) {
            return to_route('register')->withErrors(['email' => 'Email atau identitas siswa sudah terdaftar. Hubungi admin CSBI.']);
        }

        StudentRegistration::firstOrCreate(['email' => $data['email']], [
            'name' => $data['name'],
            'kelas_id' => $data['kelas_id'],
            'email_verified_at' => now(),
            'profile' => Arr::only($data, ['phone', 'birth_date', 'gender', 'address']),
        ]);

        return to_route('register')->with('submitted', true);
    }
}
