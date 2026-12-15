<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Soal extends Model
{
    protected $table = 'soal';

    protected $fillable = ['ujian_id', 'tipe', 'pertanyaan', 'bobot', 'urutan', 'kunci', 'pembahasan'];

    protected function casts(): array
    {
        return [
            'bobot' => 'float',
        ];
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function opsi(): HasMany
    {
        return $this->hasMany(OpsiSoal::class, 'soal_id')->orderBy('label');
    }
}
