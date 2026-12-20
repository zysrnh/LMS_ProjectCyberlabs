<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Paket;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.register', [
            'data' => [],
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
            'birth_date' => ['required', 'date_format:Y-m-d', 'before:'.now('Asia/Jakarta')->toDateString()],
            'gender' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'address' => ['required', 'string', 'max:500'],
            'paket_id' => ['required', 'integer', Rule::exists('paket', 'id')->where('is_active', true)],
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')->where('paket_id', $request->integer('paket_id'))],
        ], [
            'phone.regex' => 'Masukkan 9â€“15 digit nomor WhatsApp tanpa spasi.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'kelas_id.exists' => 'Pilih kelas sesuai paket.',
            'paket_id.exists' => 'Pilih paket yang aktif.',
            'email.email' => 'Periksa kembali alamat email.',
            'required' => 'Kolom ini wajib diisi.',
        ]);

        $email = $data['email'];
        if ((User::where('email', $email)->exists() || StudentRegistration::whereNotNull('student_id')->where('email', $email)->exists()) ||
            User::where('role', 'siswa')->where('kelas_id', $data['kelas_id'])
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])->exists()) {
            return to_route('register')->withInput($data)->withErrors(['name' => 'Identitas siswa sudah terdaftar. Hubungi admin CSBI.']);
        }

        $pending = StudentRegistration::whereNull('student_id')->where('kelas_id', $data['kelas_id'])
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])->exists();
        if ($pending) {
            return to_route('register')->with('submitted', true);
        }

        $entry = StudentRegistration::firstOrCreate(['email' => $email], [
            'name' => $data['name'],
            'kelas_id' => $data['kelas_id'],
            'profile' => Arr::only($data, ['phone', 'birth_date', 'gender', 'address']),
        ]);

        if (! $entry->wasRecentlyCreated) {
            return back()->withInput($data)->withErrors(['email' => 'Email sudah digunakan untuk pendaftaran lain.']);
        }

        $sent = $entry->sendStatus();

        return to_route('register')->with('submitted', true)->with('notification_sent', $sent);
    }
}
