<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attempt extends Model
{
    protected $table = 'attempt';

    protected $fillable = [
        'user_id',
        'ujian_id',
        'started_at',
        'ends_at',
        'submitted_at',
        'status',
        'nilai_pg',
        'nilai_essay',
        'nilai_akhir',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ends_at' => 'datetime',
            'submitted_at' => 'datetime',
            'nilai_pg' => 'float',
            'nilai_essay' => 'float',
            'nilai_akhir' => 'float',
            'is_published' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(Jawaban::class, 'attempt_id');
    }
}
