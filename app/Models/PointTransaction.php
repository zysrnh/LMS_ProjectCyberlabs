<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointTransaction extends Model
{
    public const TYPE_MATERIAL_READ = 'material_read';
    public const TYPE_ASSIGNMENT_SUBMITTED = 'assignment_submitted';
    public const TYPE_MATERIAL_QUIZ_COMPLETED = 'material_quiz_completed';
    public const TYPE_EXAM_COMPLETED = 'exam_completed';
    public const TYPE_ATTENDANCE_PRESENT = 'attendance_present';

    public const POINTS = [
        self::TYPE_MATERIAL_READ => 10,
        self::TYPE_ASSIGNMENT_SUBMITTED => 15,
        self::TYPE_MATERIAL_QUIZ_COMPLETED => 20,
        self::TYPE_EXAM_COMPLETED => 25,
        self::TYPE_ATTENDANCE_PRESENT => 5,
    ];

    protected $fillable = [
        'user_id',
        'activity_type',
        'source_type',
        'source_id',
        'points',
        'reason',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'source_id' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
