<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentRegistration extends Model
{
    protected $fillable = ['name', 'email', 'kelas_id', 'profile', 'email_verified_at'];

    protected $hidden = ['profile'];

    protected function casts(): array
    {
        return ['profile' => 'encrypted:array', 'email_verified_at' => 'datetime'];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }
}
