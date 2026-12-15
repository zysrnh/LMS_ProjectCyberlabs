<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataPelajaran extends Model
{
    protected $table = 'mata_pelajaran';

    protected $fillable = ['nama'];

    public function ujian(): HasMany
    {
        return $this->hasMany(Ujian::class, 'mata_pelajaran_id');
    }
}
