<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpsiSoal extends Model
{
    protected $table = 'opsi_soal';

    protected $fillable = ['soal_id', 'label', 'teks', 'is_benar'];

    protected function casts(): array
    {
        return [
            'is_benar' => 'boolean',
        ];
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'soal_id');
    }
}
