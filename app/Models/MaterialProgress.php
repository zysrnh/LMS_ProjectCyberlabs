<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaterialProgress extends Model
{
    protected $table = 'material_progress';

    protected $fillable = ['user_id', 'last_opened_at', 'completed_at', 'file_id', 'page', 'pages'];

    protected function casts(): array
    {
        return ['last_opened_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function status(): string
    {
        return $this->completed_at ? 'Selesai' : 'Sudah dibuka';
    }
}
