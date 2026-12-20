<?php

namespace App\Models;

use App\Mail\RegistrationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Mail;

class StudentRegistration extends Model
{
    public bool $sendingLimitReached = false;

    protected $fillable = ['name', 'email', 'kelas_id', 'profile', 'email_verified_at'];

    protected $hidden = ['profile', 'pin_hash', 'activation_hash'];

    protected function casts(): array
    {
        return ['profile' => 'encrypted:array', 'email_verified_at' => 'datetime', 'activation_expires_at' => 'datetime', 'activation_requested_at' => 'datetime'];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function notificationEmail(): ?string
    {
        return $this->email ?? ($this->profile['notification_email'] ?? null);
    }

    public function hasPinSession(): bool
    {
        return $this->pin_hash && session('student_pin_id') === $this->student_id
            && session('siswa_id') === $this->student_id
            && hash_equals($this->pinVersion(), (string) session('student_pin_version'));
    }

    public function profileSummary(): array
    {
        $data = $this->profile ?? [];
        $fields = [
            'Nama lengkap' => $this->name,
            'Email' => $this->notificationEmail(),
            'Nama panggilan' => $data['nickname'] ?? null,
            'Tempat lahir' => $data['birth_place'] ?? null,
            'Tanggal lahir' => $data['birth_date'] ?? null,
            'Jenis kelamin' => $data['gender'] ?? null,
            'Nomor WhatsApp' => $data['phone'] ?? null,
            'Alamat' => $data['address'] ?? null,
        ];
        $missing = array_keys(array_filter($fields, fn ($value) => blank($value)));

        return [
            'nickname' => $fields['Nama panggilan'],
            'total' => count($fields),
            'filled' => count($fields) - count($missing),
            'missing' => $missing,
        ];
    }

    public function pinVersion(): string
    {
        return hash_hmac('sha256', 'student-session:'.$this->id.':'.$this->pin_hash, config('app.key'));
    }

    public static function activationHash(string $code): string
    {
        return hash_hmac('sha256', 'student-activation:'.$code, config('app.key'));
    }

    public function sendStatus(): ?bool
    {
        $this->sendingLimitReached = false;
        $recipient = $this->notificationEmail();
        if (! $recipient) {
            return null;
        }

        if (! app()->runningUnitTests() && in_array(config('mail.default'), ['log', 'array'], true)) {
            return false;
        }

        $code = null;
        if ($this->student_id) {
            do {
                $code = (string) random_int(100000000000, 999999999999);
                $hash = static::activationHash($code);
            } while (static::where('activation_hash', $hash)->exists());
            $updated = static::whereKey($this->id)->whereNull('pin_hash')
                ->where('student_id', $this->student_id)->where('activation_hash', $this->activation_hash)
                ->update(['activation_hash' => $hash, 'activation_expires_at' => now()->addMinutes(15)]);
            if (! $updated) {
                return false;
            }
        }

        try {
            Mail::to($recipient)->send(new RegistrationStatus((bool) $this->student_id, $code));

            return true;
        } catch (\Exception $exception) {
            if (isset($hash)) {
                // A failed resend must not invalidate a previously delivered code.
                static::whereKey($this->id)->whereNull('pin_hash')->where('activation_hash', $hash)
                    ->update(['activation_hash' => $this->activation_hash, 'activation_expires_at' => $this->activation_expires_at]);
            }
            $this->sendingLimitReached = str_contains(strtolower($exception->getMessage()), 'too many emails');
            report($exception);

            return false;
        }
    }
}
