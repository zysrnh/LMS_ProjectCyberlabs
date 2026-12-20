<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LearningMaterial extends Model
{
    protected $fillable = ['kelas_id', 'mata_pelajaran_id', 'chapter', 'subchapter', 'title', 'body', 'youtube_id', 'files', 'published_at'];

    protected function casts(): array
    {
        return ['quiz' => 'array', 'cover' => 'array', 'files' => 'array', 'published_at' => 'datetime'];
    }

    public function quizVersion(): string
    {
        return hash_hmac('sha256', json_encode($this->quiz), config('app.key'));
    }

    public function progress(): HasMany
    {
        return $this->hasMany(MaterialProgress::class);
    }

    public function attachment(string $file): StreamedResponse
    {
        $attachment = $file === 'cover' ? $this->cover : ($this->files[$file] ?? null);
        if (request()->boolean('original')) {
            $attachment = $attachment['original'] ?? null;
        }
        abort_unless($attachment && Storage::disk('local')->exists($attachment['path']), 404);
        $inline = str_starts_with($attachment['type'], 'image/');

        return Storage::disk('local')->response($attachment['path'], $attachment['name'], [
            'Content-Type' => $attachment['type'], 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ], $inline ? 'inline' : 'attachment');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }
}
