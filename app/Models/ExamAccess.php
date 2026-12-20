<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

final class ExamAccess
{
    public static function isOpen(): bool
    {
        return (bool) DB::table('exam_access')->where('id', 1)->value('is_open');
    }

    public static function setOpen(bool $open): void
    {
        DB::table('exam_access')->where('id', 1)->update(['is_open' => $open]);
    }
}
