<?php

namespace App\Models;

use App\Mail\RegistrationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class StudentRegistration extends Model
{
    protected $fillable = ['name', 'email', 'kelas_id', 'profile', 'email_verified_at'];

    protected $hidden = ['profile', 'pin_hash', 'activation_hash'];

    protected function casts(): array
    {
        return ['profile' => 'encrypted:array', 'email_verified_at' => 'datetime', 'activation_expires_at' => 'datetime'];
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

    public function sendStatus(): ?bool
    {
        $recipient = $this->notificationEmail();
        if (! $recipient) {
            return null;
        }

        if (! app()->runningUnitTests() && in_array(config('mail.default'), ['log', 'array'], true)) {
            return false;
        }

        $code = null;
        if ($this->student_id) {
            $code = (string) random_int(100000, 999999);
            $updated = static::whereKey($this->id)->whereNull('pin_hash')
                ->where('student_id', $this->student_id)->where('activation_hash', $this->activation_hash)
                ->update(['activation_hash' => Hash::make($code), 'activation_expires_at' => now()->addMinutes(15)]);
            if (! $updated) {
                return false;
            }
        }

        try {
            Mail::to($recipient)->send(new RegistrationStatus((bool) $this->student_id, $code));

            return true;
        } catch (\Exception $exception) {
            report($exception);

            return false;
        }
    }
}
