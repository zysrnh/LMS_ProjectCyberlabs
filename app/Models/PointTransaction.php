<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'revoked_at',
        'revoked_reason',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'source_id' => 'integer',
            'occurred_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function activityLabel(): string
    {
        return match ($this->activity_type) {
            self::TYPE_MATERIAL_READ => __('ui.activity_material_read'),
            self::TYPE_ASSIGNMENT_SUBMITTED => __('ui.activity_assignment_submitted'),
            self::TYPE_MATERIAL_QUIZ_COMPLETED => __('ui.activity_material_quiz'),
            self::TYPE_EXAM_COMPLETED => __('ui.activity_exam_completed'),
            self::TYPE_ATTENDANCE_PRESENT => __('ui.activity_attendance_present'),
            default => __('ui.activity'),
        };
    }
}
