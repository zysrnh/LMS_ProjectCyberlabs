<?php

namespace App\Models;

use App\Services\MaterialHtmlSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LearningMaterial extends Model
{
    protected $fillable = ['kelas_id', 'mata_pelajaran_id', 'chapter', 'subchapter', 'title', 'material_type', 'body', 'assignment_instructions', 'assignment_due_at', 'assignment_max_score', 'youtube_id', 'files', 'published_at', 'quiz_access'];

    protected function casts(): array
    {
        return ['quiz' => 'array', 'cover' => 'array', 'files' => 'array', 'published_at' => 'datetime', 'quiz_released_at' => 'datetime', 'assignment_due_at' => 'datetime'];
    }

    public function renderedBody(bool $studentContext = false): string
    {
        return app(MaterialHtmlSanitizer::class)->toDisplayHtml($this->body, $studentContext);
    }

    public function editorBody(): string
    {
        return app(MaterialHtmlSanitizer::class)->toEditorHtml($this->body);
    }

    public function bodyExcerpt(int $limit = 100): string
    {
        return app(MaterialHtmlSanitizer::class)->excerpt($this->body, $limit);
    }

    public function quizAvailable(?MaterialProgress $progress): bool
    {
        if ($this->quiz_access === 'teacher') {
            return $this->quiz_released_at !== null;
        }

        return $progress?->completed_at !== null;
    }

    public function pdfReadingFinished(MaterialProgress $progress): bool
    {
        return $this->unreadPdfFiles($progress) === [];
    }

    public function unreadPdfFiles(MaterialProgress $progress): array
    {
        $unread = [];
        foreach ($this->files ?? [] as $id => $file) {
            if (($file['type'] ?? '') !== 'application/pdf') {
                continue;
            }

            $visits = $progress->visits()->where('file_id', $id);
            $pages = (int) (clone $visits)->value('pages');
            if (! $pages || $visits->count() < $pages) {
                $unread[] = $id;
            }
        }

        return $unread;
    }

    public function quizVersion(): string
    {
        return hash_hmac('sha256', json_encode($this->quiz), config('app.key'));
    }

    public function progress(): HasMany
    {
        return $this->hasMany(MaterialProgress::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(MaterialSubmission::class, 'learning_material_id');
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
