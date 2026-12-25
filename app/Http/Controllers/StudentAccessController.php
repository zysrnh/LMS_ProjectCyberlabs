<?php

namespace App\Http\Controllers;

use App\Mail\StudentPinReset;
use App\Models\StudentRegistration;
use App\Models\Kelas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudentAccessController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.student', ['step' => 'login']);
    }

    public function activationForm(): View
    {
        return view('auth.student', ['step' => 'activate']);
    }

    public function pinForm(): View|RedirectResponse
    {
        return $this->grant()
            ? view('auth.student', ['step' => 'pin'])
            : to_route('student.activate')->with('status', 'Verifikasi dulu dengan kode dari email.');
    }

    private function candidates(string $name, bool $allowEmail = false): Builder
    {
        $column = $allowEmail && filter_var($name, FILTER_VALIDATE_EMAIL) ? 'email' : 'name';

        return StudentRegistration::whereHas('student', fn ($q) => $q->where('role', 'siswa'))
            ->whereRaw("LOWER({$column}) = ?", [mb_strtolower($name)]);
    }

    private function phone(string $number): string
    {
        return preg_replace('/^(?:\+62|62)/', '0', $number);
    }

    private function matchIdentity(Request $request, string $action): StudentRegistration
    {
        $login = $action === 'login';
        $rules = ['name' => ['required', 'string', 'max:255']];
        if (! $login) {
            $rules['phone'] = ['required', 'string', 'regex:/^\+?[0-9]{9,15}$/'];
        }
        if ($login) {
            $rules['pin'] = ['required', 'string', 'regex:/^[0-9]{6}$/'];
        }
        $request->validate($rules, [
            'name.*' => $login ? 'Isi nama lengkap atau email saat daftar.' : 'Isi nama lengkap sesuai pendaftaran.',
            'phone.*' => 'Masukkan nomor WhatsApp saat daftar tanpa spasi.',
            'pin.*' => 'Masukkan PIN 6 digit.',
        ]);

        $name = $request->string('name')->squish()->toString();
        // Share the attempt limit between a student's name and email.
        $limitIdentity = $login && filter_var($name, FILTER_VALIDATE_EMAIL)
            ? ($this->candidates($name, true)->value('name') ?? $name)
            : $name;
        $key = 'student:'.$action.':'.hash('sha256', mb_strtolower($limitIdentity));
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['name' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.']);
        }
        RateLimiter::hit($key, $action === 'resend' ? 3600 : 300);

        $matches = $this->candidates($name, $login)
            ->when($login, fn ($q) => $q->whereNotNull('pin_hash'), fn ($q) => $q->whereNull('pin_hash'))
            ->get()->filter(function ($entry) use ($request, $login) {
                if ($login) {
                    return Hash::check($request->input('pin'), $entry->pin_hash);
                }

                return $this->phone($entry->profile['phone'] ?? '') === $this->phone($request->input('phone'));
            });

        if ($matches->count() !== 1) {
            throw ValidationException::withMessages(['name' => $login
                ? 'Nama/email atau PIN tidak cocok. Jika baru disetujui, aktifkan akun dulu.'
                : 'Cek nama dan nomor WhatsApp saat daftar. Permintaan hanya bisa diajukan setelah admin menyetujui pendaftaran.']);
        }
        if ($login) {
            RateLimiter::clear($key);
        }

        return $matches->first();
    }

    public function requestActivation(Request $request): RedirectResponse
    {
        $entry = $this->matchIdentity($request, 'resend');
        $created = StudentRegistration::whereKey($entry->id)->whereNotNull('student_id')
            ->whereNull('pin_hash')->whereNull('activation_requested_at')
            ->update(['activation_requested_at' => now()]);

        return to_route('student.activate')->withInput($request->only('name', 'phone'))
            ->with('status', $created
                ? 'Permintaanmu sudah masuk ke admin CSBI. Cek email setelah admin mengirim kode baru.'
                : 'Permintaanmu masih menunggu admin. Kamu tidak perlu mengajukannya lagi.');
    }

    public function identify(Request $request): RedirectResponse
    {
        $key = 'student:activate:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['activation_code' => 'Coba lagi dalam '.RateLimiter::availableIn($key).' detik.']);
        }

        $code = $request->validate([
            'activation_code' => ['required', 'string', 'max:20', 'regex:/^[0-9 -]+$/'],
        ], ['activation_code.*' => 'Masukkan 12 angka dari email CSBI.'])['activation_code'];
        $code = str_replace([' ', '-'], '', $code);
        $hash = StudentRegistration::activationHash($code);
        $matches = StudentRegistration::where('activation_hash', $hash)
            ->where('activation_expires_at', '>', now())->whereNull('pin_hash')
            ->whereHas('student', fn ($q) => $q->where('role', 'siswa'))->limit(2)->get();
        if (strlen($code) !== 12 || $matches->count() !== 1) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['activation_code' => 'Kode salah atau sudah kedaluwarsa. Cek email terbaru atau minta bantuan admin.']);
        }

        $entry = $matches->first();
        $grant = bin2hex(random_bytes(32));
        $updated = StudentRegistration::whereKey($entry->id)->whereNull('pin_hash')
            ->where('activation_hash', $entry->activation_hash)->where('activation_expires_at', '>', now())
            ->update(['activation_hash' => hash('sha256', $grant), 'activation_expires_at' => null, 'activation_requested_at' => null,
                'email_verified_at' => now()]);
        if (! $updated) {
            throw ValidationException::withMessages(['activation_code' => 'Kode sudah tidak berlaku. Cek email terbaru.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate(true);
        $request->session()->put('student_activation', [
            'id' => $entry->id, 'token' => $grant, 'expires' => now()->addMinutes(10)->timestamp,
        ]);

        return to_route('student.pin');
    }

    private function grant(): ?StudentRegistration
    {
        $grant = session('student_activation');
        if (! $grant || now()->timestamp >= $grant['expires']) {
            return null;
        }

        return StudentRegistration::whereKey($grant['id'])->whereNull('pin_hash')
            ->whereHas('student', fn ($q) => $q->where('role', 'siswa'))
            ->where('activation_hash', hash('sha256', $grant['token']))->first();
    }

    public function setPin(Request $request): RedirectResponse
    {
        $entry = $this->grant();
        if (! $entry) {
            return to_route('student.activate')->with('status', 'Sesi berakhir. Minta kode baru untuk melanjutkan.');
        }
        $this->savePin($request, $entry);

        return $this->enter($entry->refresh());
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.*' => 'Masukkan alamat email yang valid.',
        ]);
        $email = mb_strtolower(trim($data['email']));
        $response = to_route('student.forgot')->with('status', 'Jika email ini terdaftar pada akun aktif, tautan untuk membuat PIN baru akan masuk ke emailmu. Cek juga folder spam.');
        $key = 'student:reset:'.hash('sha256', $email);
        if (RateLimiter::tooManyAttempts($key, 1) || RateLimiter::tooManyAttempts($key.':hour', 5)) {
            return $response;
        }

        // Older registrations store the contact address in the encrypted profile.
        $entries = StudentRegistration::whereNotNull('pin_hash')->whereNotNull('email_verified_at')
            ->whereHas('student', fn ($query) => $query->where('role', 'siswa'))
            ->where(fn ($query) => $query->whereRaw('LOWER(email) = ?', [$email])->orWhereNull('email'))
            ->cursor()
            ->filter(fn ($entry) => mb_strtolower((string) $entry->notificationEmail()) === $email)
            ->take(2)->collect();
        if ($entries->count() !== 1) {
            return $response;
        }

        RateLimiter::hit($key, 60);
        RateLimiter::hit($key.':hour', 3600);
        $entry = $entries->first();
        $url = URL::temporarySignedRoute('student.reset', now()->addMinutes(15), [
            'id' => $entry->id,
            'version' => $entry->pinVersion(),
        ]);
        try {
            Mail::to($entry->notificationEmail())->send(new StudentPinReset($url));
        } catch (\Exception $exception) {
            report($exception);
        }

        return $response;
    }

    private function resetEntry(Request $request, int $id): ?StudentRegistration
    {
        if (! $request->hasValidSignature()) {
            return null;
        }

        $entry = StudentRegistration::whereNotNull('pin_hash')->whereNotNull('email_verified_at')
            ->whereHas('student', fn ($q) => $q->where('role', 'siswa'))->find($id);

        return $entry && hash_equals($entry->pinVersion(), (string) $request->query('version')) ? $entry : null;
    }

    public function resetForm(Request $request, int $id): View|RedirectResponse
    {
        if (! $this->resetEntry($request, $id)) {
            return $this->invalidLink();
        }

        return view('auth.student', ['step' => 'pin', 'resetUrl' => $request->url().'?'.$request->server('QUERY_STRING')]);
    }

    private function invalidLink(): RedirectResponse
    {
        return to_route('student.forgot')->withErrors(['email' => 'Tautan sudah digunakan atau kedaluwarsa. Minta tautan baru di sini.']);
    }

    public function resetPin(Request $request, int $id): RedirectResponse
    {
        $entry = $this->resetEntry($request, $id);
        if (! $entry) {
            return $this->invalidLink();
        }

        $this->savePin($request, $entry);
        RateLimiter::clear('student:login:'.hash('sha256', mb_strtolower($entry->name)));
        $request->session()->forget(['siswa_id', 'student_pin_id', 'student_pin_version', 'student_activation']);
        $request->session()->regenerate(true);

        return to_route('student.login')->with('success', 'PIN berhasil diubah. Silakan masuk dengan PIN baru.');
    }

    private function savePin(Request $request, StudentRegistration $entry): void
    {
        $pin = $request->validate(['pin' => ['required', 'string', 'regex:/^[0-9]{6}$/', 'confirmed']], [
            'pin.confirmed' => 'Kedua PIN harus sama.',
            'pin.*' => 'PIN harus terdiri dari 6 angka.',
        ])['pin'];

        $key = 'student:set-pin:'.$entry->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['pin' => 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.']);
        }
        RateLimiter::hit($key, 300);
        DB::transaction(function () use ($entry, $pin) {
            $others = $this->candidates($entry->name)->lockForUpdate()->get();
            if ($others->contains(fn ($other) => $other->pin_hash && Hash::check($pin, $other->pin_hash))) {
                throw ValidationException::withMessages(['pin' => 'Pilih PIN yang berbeda.']);
            }
            $updated = StudentRegistration::whereKey($entry->id)->where('pin_hash', $entry->pin_hash)
                ->where('activation_hash', $entry->activation_hash)
                ->update(['pin_hash' => Hash::make($pin), 'activation_hash' => null]);
            abort_unless($updated, 409);
        });
    }

    public function login(Request $request): RedirectResponse
    {
        return $this->enter($this->matchIdentity($request, 'login'));
    }

    public function switchClass(Request $request): RedirectResponse
    {
        $entry = StudentRegistration::with('student')->where('student_id', session('student_pin_id'))->first();
        abort_unless($entry?->hasPinSession() && $entry->student?->isSiswa() && $entry->student->all_packages_access, 403);
        $data = $request->validate(['kelas_id' => ['required', 'integer']]);
        $class = Kelas::whereHas('paket', fn ($query) => $query->where('is_active', true))->findOrFail($data['kelas_id']);
        $request->session()->put('student_class_id', $class->id);

        return to_route('student.dashboard')->with('status', 'Kelas belajar berhasil diganti.');
    }

    private function enter(StudentRegistration $entry): RedirectResponse
    {
        session()->regenerate(true);
        session()->forget(['student_activation', 'student_class_id']);
        session(['student_pin_version' => $entry->pinVersion(), 'student_pin_id' => $entry->student_id, 'siswa_id' => $entry->student_id]);

        return redirect()->intended(route('student.dashboard'));
    }
}
