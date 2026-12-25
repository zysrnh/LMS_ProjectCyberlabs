<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceSession extends Model
{
    protected $fillable = ['kelas_id', 'mata_pelajaran_id', 'teacher_id', 'scheduled_on', 'starts_at', 'ends_at', 'meeting_url', 'meeting_notes'];

    protected function casts(): array
    {
        return ['scheduled_on' => 'date:Y-m-d'];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(SessionAttendance::class);
    }
}
