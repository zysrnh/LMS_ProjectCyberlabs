<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialProgress extends Model
{
    protected $table = 'material_progress';

    protected $fillable = ['user_id', 'last_opened_at', 'completed_at', 'file_id', 'page', 'pages'];

    protected function casts(): array
    {
        return ['quiz_result' => 'array', 'last_counted_at' => 'datetime', 'last_opened_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public static function duration(?int $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }

        $parts = [];
        foreach ([86400 => 'hari', 3600 => 'jam', 60 => 'menit', 1 => 'detik'] as $unit => $label) {
            if ($seconds >= $unit) {
                $parts[] = intdiv($seconds, $unit).' '.$label;
                $seconds %= $unit;
            }
        }

        return $parts ? implode(' ', array_slice($parts, 0, 2)) : '0 detik';
    }

    public function elapsedSeconds(): ?int
    {
        return $this->completed_at ? max(0, $this->completed_at->timestamp - $this->created_at->timestamp) : null;
    }

    public function visits(): HasMany
    {
        return $this->hasMany(MaterialPage::class, 'progress_id');
    }

    public function status(): string
    {
        return $this->completed_at ? 'Selesai' : 'Sudah dibuka';
    }
}
