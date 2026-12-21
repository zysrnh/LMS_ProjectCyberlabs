<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'nis', 'email', 'password', 'role', 'kelas_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'all_packages_access' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'superadmin'], true);
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isPengawas(): bool
    {
        return $this->role === 'pengawas';
    }

    public function paketAjar(): BelongsToMany
    {
        return $this->belongsToMany(Paket::class, 'guru_paket', 'user_id', 'paket_id');
    }

    public function isGuru(): bool
    {
        return $this->role === 'guru';
    }

    public function isSiswa(): bool
    {
        return $this->role === 'siswa';
    }

    public function withStudentClassContext(): self
    {
        if (! $this->isSiswa() || ! $this->all_packages_access || ! $this->registration?->hasPinSession()) {
            return $this;
        }

        $classId = session('student_class_id');
        if ($classId) {
            $class = Kelas::whereHas('paket', fn ($query) => $query->where('is_active', true))->find($classId);
            if ($class) {
                // This context applies to the current request only.
                $this->setAttribute('kelas_id', $class->id)->setRelation('kelas', $class);
            }
        }

        return $this;
    }

    public function registration(): HasOne
    {
        return $this->hasOne(StudentRegistration::class, 'student_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class, 'user_id');
    }

    public function materialSubmissions(): HasMany
    {
        return $this->hasMany(MaterialSubmission::class);
    }
}
