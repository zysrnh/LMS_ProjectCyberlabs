<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = ['paket_id', 'nama'];

    public function paket(): BelongsTo
    {
        return $this->belongsTo(Paket::class, 'paket_id');
    }

    public function ujian(): HasMany
    {
        return $this->hasMany(Ujian::class, 'kelas_id');
    }

    public function publishedMaterials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class, 'kelas_id')->whereNotNull('published_at')
            ->orderBy('mata_pelajaran_id')->orderBy('chapter')->orderBy('subchapter')->orderBy('id');
    }

    public function siswa(): HasMany
    {
        return $this->hasMany(User::class, 'kelas_id');
    }
}
