<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Jawaban extends Model
{
    protected $table = 'jawaban';

    protected $fillable = ['attempt_id', 'soal_id', 'opsi_id', 'teks', 'file_path', 'is_ragu', 'skor', 'dinilai_oleh'];

    protected function casts(): array
    {
        return [
            'is_ragu' => 'boolean',
            'skor' => 'float',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class, 'attempt_id');
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'soal_id');
    }

    public function opsi(): BelongsTo
    {
        return $this->belongsTo(OpsiSoal::class, 'opsi_id');
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dinilai_oleh');
    }
}
