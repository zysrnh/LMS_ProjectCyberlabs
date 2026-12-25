<?php

namespace App\Http\Controllers;

use App\Models\ExamAccess;
use App\Models\LearningMaterial;
use App\Models\StudentRegistration;
use App\Models\MaterialSubmission;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentMaterialController implements HasMiddleware
{
    public static function middleware(): array
    {
        return [function (Request $request, Closure $next): Response {
            $entry = session('student_pin_id') ? StudentRegistration::with('student.kelas.paket')
                ->where('student_id', session('student_pin_id'))->first() : null;
            if (! $entry?->hasPinSession() || $entry->student?->role !== 'siswa' || ! $entry->student->kelas) {
                return session()->has('siswa_id')
                    ? to_route('student.login')
                    : redirect()->guest(route('student.login'));
            }
            $request->attributes->set('learner', $entry->student->setRelation('registration', $entry)->withStudentClassContext());

            return $next($request);
        }];
    }

    private function student(): User
    {
        return request()->attributes->get('learner');
    }

    private function materials(): Builder
    {
        $siswa = $this->student();

        return LearningMaterial::query()
            ->whereNotNull('published_at')
            ->whereHas('kelas.paket', fn ($query) => $query->where('is_active', true))
            ->when(! $siswa->all_packages_access, fn (Builder $query) => $query->where('kelas_id', $siswa->kelas_id))
            ->orderBy('mata_pelajaran_id')->orderBy('chapter')->orderBy('subchapter')->orderBy('id');
    }

    private function material(int $id): LearningMaterial
    {
        return $this->materials()->findOrFail($id);
    }

    public function index(): View
    {
        $siswa = $this->student();

        return view('siswa.materials', [
            'siswa' => $siswa,
            'examsOpen' => ExamAccess::isOpen(),
            'lessons' => $this->materials()->with([
                'subject',
                'progress' => fn ($query) => $query->where('user_id', $siswa->id)
                    ->withCount(['visits' => fn ($visits) => $visits->whereColumn('material_pages.file_id', 'material_progress.file_id')]),
            ])
                ->get(['id', 'title', 'chapter', 'subchapter', 'mata_pelajaran_id', 'cover', 'body', 'youtube_id']),
        ]);
    }

    public function tasks(): View
    {
        $siswa = $this->student();
        $lessons = $this->materials()
            ->where('material_type', 'lkpd')
            ->with([
                'subject',
                'submissions' => fn ($query) => $query->where('user_id', $siswa->id),
            ])
            ->orderBy('assignment_due_at')
            ->orderBy('id')
            ->get(['id', 'title', 'chapter', 'subchapter', 'mata_pelajaran_id', 'assignment_instructions', 'assignment_due_at', 'assignment_max_score', 'material_type']);

        return view('siswa.tasks', [
            'siswa' => $siswa,
            'examsOpen' => ExamAccess::isOpen(),
            'tasks' => $lessons,
        ]);
    }

    public function show(int $id): View
    {
        $siswa = $this->student();
        $item = $this->material($id);
        $progress = $item->progress()->firstOrCreate(['user_id' => $siswa->id], ['last_opened_at' => now()]);
        $progress->increment('opens', 1, ['last_opened_at' => now()]);

        $positions = $progress->visits()->latest('updated_at')->latest('id')->get()->unique('file_id')->keyBy('file_id');
        $positions->put($progress->file_id, $progress);

        $unreadPdfs = $progress->completed_at ? [] : $item->unreadPdfFiles($progress);
        $readingFinished = $unreadPdfs === [];
        $submission = $item->material_type === 'lkpd'
            ? $item->submissions()->where('user_id', $siswa->id)->first()
            : null;

        $unfinished = $this->materials()
            ->whereDoesntHave('progress', fn ($query) => $query->where('user_id', $siswa->id)->whereNotNull('completed_at'))
            ->with('subject')
            ->get();

        return view('siswa.material', compact('siswa', 'item', 'progress', 'positions', 'readingFinished', 'unreadPdfs', 'unfinished', 'submission') + ['examsOpen' => ExamAccess::isOpen()]);
    }

    public function submitAssignment(Request $request, int $id): RedirectResponse
    {
        $item = $this->material($id);
        abort_unless($item->material_type === 'lkpd', 404);
        abort_if($item->assignment_due_at?->isPast(), 422, 'Batas pengumpulan tugas sudah lewat.');
        $data = $request->validate([
            'submission' => 'required|file|extensions:pdf,doc,docx,jpg,jpeg,png|max:10240',
        ], ['submission.required' => 'Pilih file jawaban terlebih dahulu.', 'submission.*' => 'Jawaban harus berupa PDF, Word, JPG, atau PNG dengan ukuran maksimal 10 MB.']);
        $file = $data['submission'];
        $path = $file->store('materi/submissions', 'local');
        abort_unless($path, 422, 'Jawaban gagal disimpan.');
        $submission = $item->submissions()->where('user_id', $this->student()->id)->first();
        $oldPath = $submission?->file_path;
        $submission ??= new MaterialSubmission(['learning_material_id' => $item->id, 'user_id' => $this->student()->id]);
        $submission->fill([
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'submitted_at' => now(),
            'score' => null,
            'feedback' => null,
            'graded_by' => null,
            'graded_at' => null,
        ])->save();
        if ($oldPath && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        app(\App\Services\LearningPointService::class)->awardAssignmentSubmitted((int) $this->student()->id, $item, $submission->submitted_at);

        return back()->with('status', 'Jawaban tugas berhasil dikirim.');
    }

    public function quiz(Request $request, int $id): RedirectResponse
    {
        $item = $this->material($id);
        abort_unless($item->quiz, 404);
        $progress = $item->progress()->where('user_id', $this->student()->id)->firstOrFail();
        abort_unless($item->quizAvailable($progress), 403, 'Kuis belum tersedia. Selesaikan materi dan tunggu jika guru perlu membuka kuis.');
        $version = $item->quizVersion();
        if ($request->input('version') !== $version) {
            return back()->withErrors(['answers' => 'Soal berubah. Silakan periksa kuis terbaru.']);
        }

        $correct = $total = 0;
        $essays = [];
        $pairs = [];
        foreach ($item->quiz as $i => $question) {
            $answer = $request->input("answers.$i");
            $valid = is_string($answer) && trim($answer) !== '' && mb_strlen($answer) <= 3000;
            if ($question['type'] === 'ESAI') {
                $essays[$i] = $answer;
            } else {
                $total++;
                if ($question['type'] === 'PG') {
                    $valid = $valid && in_array($answer, ['A','B','C','D'], true)
                        && array_filter($question['parts'][ord($answer)-64], 'strlen');
                    $correct += (int) ($answer === $question['key']);
                } else {
                    $valid = $valid && ! in_array($answer, $pairs, true)
                        && collect($item->quiz)->where('type', 'PASANG')->contains(fn ($q) => hash('sha256', $q['parts'][1]['image']) === $answer);
                    $pairs[] = $answer;
                    $correct += (int) ($answer === hash('sha256', $question['parts'][1]['image']));
                }
            }
            if (! $valid) {
                return back()->withInput()->withErrors(['answers' => 'Periksa jawaban nomor '.($i + 1).'. Setiap pasangan hanya boleh dipilih sekali.']);
            }
        }
        $progress->quiz_result = compact('version', 'correct', 'total', 'essays');
        $progress->save();

        app(\App\Services\LearningPointService::class)->awardMaterialQuizCompleted((int) $this->student()->id, $item, now());

        return redirect()->to(route('student.materials.show', $item).'#kuis')->with('status', 'Jawaban kuis tersimpan.');
    }

    public function file(int $id, string $file): StreamedResponse
    {
        return $this->material($id)->attachment($file);
    }

    public function editorImage(string $file): StreamedResponse
    {
        $file = basename($file);
        abort_unless(preg_match('/^[A-Za-z0-9-]+\.(jpg|jpeg|png|webp|gif)$/i', $file) === 1, 404);
        $path = 'materi/editor-images/'.$file;
        abort_unless(Storage::disk('local')->exists($path), 404);
        abort_unless($this->materials()->where('body', 'like', '%'.$file.'%')->exists(), 404);

        return Storage::disk('local')->response($path, $file, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    public function page(Request $request, int $id): JsonResponse
    {
        $item = $this->material($id);
        $data = $request->validate([
            'file_id' => 'required|uuid',
            'page' => 'required|integer|min:1|lte:pages',
            'pages' => 'required|integer|min:1|max:100000',
        ]);
        abort_unless(($item->files[$data['file_id']]['type'] ?? '') === 'application/pdf', 422);

        return DB::transaction(function () use ($item, $data): JsonResponse {
            $progress = $item->progress()->where('user_id', $this->student()->id)->lockForUpdate()->firstOrFail();
            $visits = $progress->visits()->where('file_id', $data['file_id']);
            $total = $visits->value('pages');
            abort_if($total && $total !== (int) $data['pages'], 422);
            $progress->update($data + ['last_opened_at' => now()]);
            $progress->visits()->updateOrCreate(['file_id' => $data['file_id'], 'page' => $data['page']], $data)->touch();

            return response()->json(['saved' => true, 'visited' => $visits->count()]);
        });
    }

    public function track(Request $request, int $id): Response
    {
        $this->recordTime($request, $id, false);

        return response()->noContent();
    }

    private function recordTime(Request $request, int $id, bool $finish): void
    {
        $request->validate(['seconds' => [$finish ? 'sometimes' : 'required', 'integer', 'min:0', 'max:30']]);
        $item = $this->material($id);
        DB::transaction(function () use ($request, $item, $finish): void {
            $progress = $item->progress()->where('user_id', $this->student()->id)->lockForUpdate()->firstOrFail();
            if ($progress->completed_at) {
                return;
            }

            $now = now();
            if ($request->integer('seconds') > 0) {
                $elapsed = $now->timestamp - ($progress->last_counted_at ?? $progress->created_at)->timestamp;
                $progress->active_seconds += min(max(0, $elapsed), $request->integer('seconds'));
                $progress->last_counted_at = $now;
            }
            if ($finish) {
                $progress->completed_at = $now;
                $progress->last_opened_at = $now;
            }
            $progress->save();
        });
    }

    public function complete(Request $request, int $id): RedirectResponse
    {
        $item = $this->material($id);
        $progress = $item->progress()->where('user_id', $this->student()->id)->firstOrFail();
        if (! $progress->completed_at && ! $item->pdfReadingFinished($progress)) {
            return redirect()->to(route('student.materials.show', $item).'#materi-baca')
                ->with('status', 'Buka semua halaman PDF terlebih dahulu.');
        }
        $this->recordTime($request, $id, true);
        if ($progress->fresh()?->completed_at) {
            app(\App\Services\LearningPointService::class)->awardMaterialRead((int) $this->student()->id, $item, $progress->fresh()->completed_at);
        }

        if ($item->quiz) {
            return redirect()->to(route('student.materials.show', $item).'#kuis')->with('success', 'Materi berhasil ditandai selesai.');
        }

        return to_route('student.materials')->with('success', 'Materi sudah ditandai selesai.');
    }
}
