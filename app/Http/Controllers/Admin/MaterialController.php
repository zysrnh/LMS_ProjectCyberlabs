<?php

namespace App\Http\Controllers\Admin;

use App\Models\LearningMaterial;
use App\Models\MataPelajaran;
use App\Models\MaterialProgress;
use App\Models\MaterialSubmission;
use App\Notifications\StudentNotice;
use App\Services\StudentNotifier;
use App\Services\MaterialHtmlSanitizer;
use App\Services\MaterialQuiz;
use App\Services\WordDocumentHtmlImporter;
use App\Services\WordMaterial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class MaterialController
{
    public function __construct(private AdminData $data, private WordMaterial $word) {}

    private function packages(): Builder
    {
        return $this->data->packages()->whereIn('nama', ['Paket A', 'Paket B', 'Paket C']);
    }

    private function materials(): Builder
    {
        return LearningMaterial::whereHas('kelas', fn (Builder $q) => $q->whereIn('paket_id', $this->packages()->select('id')));
    }

    private function options(): array
    {
        return [
            'groups' => $this->packages()->with('kelas:id,paket_id,nama')->orderBy('nama')->get(['id', 'nama']),
            'subjects' => MataPelajaran::orderBy('nama')->get()->map(fn (MataPelajaran $subject): array => ['label' => $subject->nama, 'value' => $subject->id])->all(),
        ];
    }

    private function filteredMaterials(Request $request, bool $onlyAssignments): Builder
    {
        $request->validate(['paket_id' => 'nullable|integer', 'kelas_id' => 'nullable|integer', 'mata_pelajaran_id' => 'nullable|integer', 'q' => 'nullable|string|max:150', 'status' => 'nullable|in:draft,published']);

        return $this->materials()
            ->when($onlyAssignments,
                fn (Builder $q) => $q->where('material_type', 'lkpd'),
                fn (Builder $q) => $q->where(fn (Builder $type) => $type->whereNull('material_type')->orWhere('material_type', '!=', 'lkpd'))
            )
            ->when($request->integer('paket_id'), fn (Builder $q, int $id) => $q->whereHas('kelas', fn (Builder $class) => $class->where('paket_id', $id)))
            ->when($request->integer('kelas_id'), fn (Builder $q, int $id) => $q->where('kelas_id', $id))
            ->when($request->integer('mata_pelajaran_id'), fn (Builder $q, int $id) => $q->where('mata_pelajaran_id', $id))
            ->when($request->status === 'draft', fn (Builder $q) => $q->whereNull('published_at'))
            ->when($request->status === 'published', fn (Builder $q) => $q->whereNotNull('published_at'))
            ->when($request->filled('q'), fn (Builder $q) => $q->whereAny(['title', 'chapter', 'subchapter'], 'like', '%'.$request->q.'%'));
    }

    public function index(Request $request): View
    {
        $query = $this->filteredMaterials($request, false);
        $progress = MaterialProgress::query()
            ->join('learning_materials as lesson', 'lesson.id', '=', 'material_progress.learning_material_id')
            ->join('users', 'users.id', '=', 'material_progress.user_id')
            ->where('users.role', 'siswa')->whereColumn('users.kelas_id', 'lesson.kelas_id')
            ->whereIn('lesson.id', (clone $query)->select('learning_materials.id'))
            ->selectRaw('COUNT(DISTINCT user_id) AS readers, COUNT(completed_at) AS finished')->first();
        $drafts = (clone $query)->whereNull('published_at')->count();
        $items = $query->with(['kelas.paket', 'subject'])
            ->orderBy('kelas_id')->orderBy('mata_pelajaran_id')->orderBy('chapter')->orderBy('subchapter')->orderBy('id')
            ->paginate(12)->withQueryString();

        return view('admin.materi.index', $this->options() + compact('items', 'drafts', 'progress') + ['isAssignments' => false]);
    }

    public function assignments(Request $request): View
    {
        $query = $this->filteredMaterials($request, true);
        $submissions = \App\Models\MaterialSubmission::query()
            ->whereIn('learning_material_id', (clone $query)->select('learning_materials.id'))
            ->selectRaw('COUNT(*) AS total, COUNT(graded_at) AS graded')
            ->first();
        $drafts = (clone $query)->whereNull('published_at')->count();
        $items = $query->with(['kelas.paket', 'subject'])
            ->orderBy('kelas_id')->orderBy('mata_pelajaran_id')->orderBy('chapter')->orderBy('subchapter')->orderBy('id')
            ->paginate(12)->withQueryString();

        return view('admin.materi.index', $this->options() + compact('items', 'drafts', 'submissions') + ['isAssignments' => true]);
    }

    public function create(Request $request): View
    {
        $item = new LearningMaterial;
        $item->material_type = $request->query('type') === 'lkpd' ? 'lkpd' : 'materi';

        return view('admin.materi.form', $this->options() + ['item' => $item]);
    }

    public function edit(int $materi): View
    {
        $item = $this->materials()->findOrFail($materi);
        $disk = Storage::disk('local');
        $attachments = [];
        foreach ($item->files as $id => $file) {
            $attachments[] = [
                'id' => $id,
                'name' => $file['name'],
                'size' => $disk->exists($file['path']) ? $disk->size($file['path']) : null,
                'type' => $file['type'],
                'hasOriginal' => isset($file['original']),
                'url' => route('admin.materi.file', [$item, $id]),
            ];
        }

        return view('admin.materi.form', $this->options() + compact('item', 'attachments'));
    }

    public function show(int $materi): View
    {
        $item = $this->materials()->findOrFail($materi);

        return view('admin.materi.show', ['item' => $item, 'report' => $item->published_at ? $this->data->materialReport($item) : null]);
    }

    public function submissions(int $materi): View
    {
        $item = $this->materials()->with(['kelas.paket', 'subject'])->findOrFail($materi);
        abort_unless($item->material_type === 'lkpd', 404);
        $submissions = $item->submissions()->with('user')->orderByDesc('submitted_at')->get();

        return view('admin.materi.submissions', compact('item', 'submissions'));
    }

    public function gradeSubmission(Request $request, int $materi, int $submission): RedirectResponse
    {
        $item = $this->materials()->findOrFail($materi);
        abort_unless($item->material_type === 'lkpd', 404);
        $entry = $item->submissions()->findOrFail($submission);
        $maxScore = $item->assignment_max_score ?? 100;
        $data = $request->validate([
            'score' => ['nullable', 'numeric', 'min:0', 'max:'.$maxScore],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);
        $entry->update([
            'score' => $data['score'] ?? null,
            'feedback' => $data['feedback'] ?? null,
            'graded_by' => $request->user()->id,
            'graded_at' => now(),
        ]);
        if ($entry->score !== null && $entry->wasChanged('score')) {
            app(StudentNotifier::class)->send($entry->user, new StudentNotice(
                'Nilai tugas tersedia',
                'Tugas '.$item->title.' sudah dinilai.',
                route('student.materials.show', $item, false),
                'grade',
            ));
        }

        return back()->with('status', 'Penilaian tugas berhasil disimpan.');
    }

    public function submissionFile(int $materi, int $submission): StreamedResponse
    {
        $item = $this->materials()->findOrFail($materi);
        $entry = $item->submissions()->findOrFail($submission);
        abort_unless(Storage::disk('local')->exists($entry->file_path), 404);

        return Storage::disk('local')->download($entry->file_path, $entry->original_name, ['Content-Type' => $entry->mime_type]);
    }

    public function file(int $materi, string $file): StreamedResponse
    {
        return $this->materials()->findOrFail($materi)->attachment($file);
    }

    public function importQuiz(Request $request, MaterialQuiz $quiz): array
    {
        $request->validate(['document' => 'required|file|extensions:docx|max:8192']);

        return $quiz->import($request->file('document')->getRealPath());
    }

    public function uploadEditorImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,jpg,png,webp,gif|extensions:jpg,jpeg,png,webp,gif|max:3072|dimensions:max_width=5000,max_height=5000',
        ], [
            'image.*' => 'Pilih gambar JPG, PNG, WebP, atau GIF maksimal 3 MB (maks. 5.000 px).',
        ]);

        $image = $request->file('image');
        $extension = strtolower($image->extension() ?: 'png');
        $fileName = (string) Str::uuid().'.'.($extension === 'jpeg' ? 'jpg' : $extension);
        $path = $image->storeAs('materi/editor-images', $fileName, 'local');
        if (! $path) {
            throw ValidationException::withMessages(['image' => 'Gambar gagal diunggah. Coba lagi.']);
        }

        return response()->json([
            'url' => route('admin.materi.editor-image.show', $fileName, false),
        ]);
    }

    public function importWordToEditor(Request $request, WordDocumentHtmlImporter $importer): JsonResponse
    {
        $request->validate([
            'document' => 'required|file|extensions:docx|max:10240',
        ], [
            'document.*' => 'Pilih dokumen Word (.docx) dengan ukuran maksimal 10 MB.',
        ]);

        return response()->json([
            'html' => $importer->import($request->file('document')->getRealPath()),
        ]);
    }

    public function editorImage(string $file): StreamedResponse
    {
        $file = basename($file);
        abort_unless(preg_match('/^[A-Za-z0-9-]+\.(jpg|jpeg|png|webp|gif)$/i', $file) === 1, 404);
        $path = 'materi/editor-images/'.$file;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, $file, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    public function releaseQuiz(Request $request, int $materi): RedirectResponse
    {
        $item = $this->materials()->findOrFail($materi);
        abort_unless($item->quiz, 422);
        $action = $request->validate(['action' => 'required|in:open,close'])['action'];
        $item->quiz_access = 'teacher';
        $item->quiz_released_at = $action === 'open' ? ($item->quiz_released_at ?? now()) : null;
        $item->save();

        return to_route('admin.materi.show', $item)->with('status', $item->quiz_released_at ? 'Kuis dibuka untuk kelas.' : 'Kuis dikunci kembali.');
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new LearningMaterial);
    }

    public function update(Request $request, int $materi): RedirectResponse
    {
        return $this->save($request, $this->materials()->findOrFail($materi));
    }

    private function save(Request $request, LearningMaterial $item): RedirectResponse
    {
        $wasPublished = $item->published_at !== null;
        $data = $request->validate([
            'paket_id' => 'required|integer',
            'kelas_id' => 'required|integer',
            'mata_pelajaran_id' => 'required|integer|exists:mata_pelajaran,id',
            'chapter' => 'required|string|max:120',
            'subchapter' => 'nullable|string|max:120',
            'title' => 'required|string|max:180',
            'material_type' => 'nullable|in:materi,lkpd',
            'body' => 'nullable|string|max:500000',
            'assignment_instructions' => 'nullable|string|max:100000',
            'assignment_due_at' => 'nullable|date',
            'assignment_max_score' => 'nullable|integer|min:1|max:1000',
            'youtube' => 'nullable|string|max:500|url:https',
            'status' => 'required|in:draft,published',
            'quiz_access' => 'nullable|in:after_read,teacher',
            'cover' => 'nullable|image|mimes:jpeg,jpg,png,webp|extensions:jpg,jpeg,png,webp|max:2048|dimensions:max_width=5000,max_height=5000',
            'remove_cover' => 'nullable|boolean',
            'uploads' => 'nullable|array|max:8',
            'uploads.*' => 'required|file|extensions:pdf,jpg,jpeg,png,webp,doc,docx,ppt,pptx,xls,xlsx|mimes:pdf,jpg,jpeg,png,webp,doc,docx,ppt,pptx,xls,xlsx|max:10240',
            'remove' => 'nullable|array|max:8',
            'remove.*' => 'uuid',
        ], [
            'required' => ':attribute wajib diisi.',
            'youtube.url' => 'Gunakan tautan YouTube yang diawali https://.',
            'uploads.*.extensions' => 'Ekstensi file tidak didukung.',
            'cover.*' => 'Pilih sampul JPG, PNG, atau WebP hingga 2 MB dengan sisi maksimal 5.000 piksel.',
            'uploads.*.mimes' => 'Pilih PDF, gambar JPG, PNG, WebP, atau dokumen Word, Excel, dan PowerPoint.',
            'uploads.*.max' => 'Ukuran tiap file maksimal 10 MB.',
        ], ['title' => 'Judul', 'chapter' => 'Bab', 'kelas_id' => 'Kelas', 'paket_id' => 'Paket', 'mata_pelajaran_id' => 'Mata pelajaran']);
        $data['material_type'] = $data['material_type'] ?? 'materi';
        if (! $this->packages()->whereKey($data['paket_id'])->whereHas('kelas', fn (Builder $q) => $q->whereKey($data['kelas_id']))->exists()) {
            throw ValidationException::withMessages(['kelas_id' => 'Pilih kelas yang sesuai dengan paket.']);
        }
        $video = null;
        if ($request->filled('youtube')) {
            if (! preg_match('~^https://(?:(?:www\.|m\.)?youtube\.com/(?:watch\?(?:[^#]*&)?v=|shorts/|embed/)|youtu\.be/)([\w-]{11})(?:[?&#].*)?$~iD', $data['youtube'], $match)) {
                throw ValidationException::withMessages(['youtube' => 'Gunakan tautan video YouTube yang valid.']);
            }
            $video = $match[1];
        }

        if ($request->has('quiz')) {
            $request->validate(['quiz' => 'required|string|json']);
            $item->quiz = app(MaterialQuiz::class)->validate(json_decode($request->quiz, true));
        }

        $cleanBody = app(MaterialHtmlSanitizer::class)->sanitize($request->input('body'));

        $uploads = $request->file('uploads', []);
        $removed = array_intersect_key($item->files ?? [], array_flip($data['remove'] ?? []));
        $files = array_diff_key($item->files ?? [], $removed);
        if ($data['material_type'] !== 'lkpd' && ! $files && ! $uploads && ! $video && $cleanBody === null) {
            throw ValidationException::withMessages(['body' => 'Tambahkan isi materi di editor, video YouTube, atau lampiran PDF.']);
        }
        if ($data['material_type'] === 'lkpd' && ! $request->filled('assignment_instructions')) {
            throw ValidationException::withMessages(['assignment_instructions' => 'Instruksi tugas wajib diisi.']);
        }
        if (count($files) + count($uploads) > 8) {
            throw ValidationException::withMessages(['uploads' => 'Satu materi bisa memuat hingga 8 file.']);
        }

        $cover = $item->cover;
        if ($request->boolean('remove_cover') || $request->hasFile('cover')) {
            if ($cover) {
                $removed[] = $cover;
            }
            $cover = null;
        }
        $added = [];
        try {
            if ($image = $request->file('cover')) {
                $path = $image->store('materi/covers', 'local');
                if (! $path) {
                    throw ValidationException::withMessages(['cover' => 'Sampul gagal disimpan. Coba lagi.']);
                }
                $added[] = $path;
                $cover = ['path' => $path, 'name' => 'sampul.'.$image->extension(), 'type' => $image->getMimeType()];
            }
            foreach ($uploads as $upload) {
                $path = $upload->store('materi', 'local');
                if (! $path) {
                    throw ValidationException::withMessages(['uploads' => 'File tidak berhasil disimpan. Coba lagi.']);
                }
                $added[] = $path;
                $file = ['path' => $path, 'name' => $upload->getClientOriginalName(), 'type' => $upload->getMimeType()];
                if ($this->word->isWord($file)) {
                    $file = $this->word->convert($file);
                    $added[] = $file['path'];
                }
                $files[(string) Str::uuid()] = $file;
            }
            DB::transaction(function () use ($item, $request, $data, $video, $files, $cover, $cleanBody): void {
                if ($item->exists) {
                    $current = $this->materials()->lockForUpdate()->findOrFail($item->id);
                    if ($current->files !== $item->files || $current->cover !== $item->cover) {
                        throw ValidationException::withMessages(['uploads' => 'Lampiran berubah. Muat ulang halaman lalu coba lagi.']);
                    }
                } else {
                    $item->created_by = $request->user()->id;
                }
                $access = $data['quiz_access'] ?? $item->quiz_access ?? 'after_read';
                if ($item->quiz_access !== $access || $item->isDirty('quiz')) {
                    $item->quiz_released_at = null;
                }
                $item->fill($request->only(['kelas_id', 'mata_pelajaran_id', 'chapter', 'subchapter', 'title', 'material_type', 'assignment_instructions', 'assignment_due_at', 'assignment_max_score']));
                $item->body = $cleanBody;
                if (! empty($data['assignment_due_at'])) {
                    $item->assignment_due_at = Carbon::parse($data['assignment_due_at'], 'Asia/Jakarta')->utc();
                }
                if ($item->material_type === 'lkpd') {
                    $item->quiz = [];
                } else {
                    $item->assignment_instructions = null;
                    $item->assignment_due_at = null;
                    $item->assignment_max_score = null;
                }
                $item->quiz_access = $access;
                $item->youtube_id = $video;
                $item->cover = $cover;
                $item->files = $files;
                $item->published_at = $data['status'] === 'published' ? ($item->published_at ?? now()) : null;
                $item->save();
                if (isset($current)) {
                    $deleted = array_keys(array_diff_key($current->files, $files));
                    if ($deleted) {
                        $item->progress()->whereIn('file_id', $deleted)->update(['file_id' => null, 'page' => null, 'pages' => null]);
                    }
                }
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($added);
            throw $error;
        }
        $this->deleteFiles($removed);
        if ($item->published_at && ! $wasPublished) {
            app(StudentNotifier::class)->sendToClass($item->kelas_id, new StudentNotice(
                $item->material_type === 'lkpd' ? 'Tugas baru' : 'Materi baru',
                $item->title.' sudah tersedia.',
                route($item->material_type === 'lkpd' ? 'student.tasks' : 'student.materials.show',
                    $item->material_type === 'lkpd' ? [] : $item, false),
                $item->material_type === 'lkpd' ? 'task' : 'material',
            ), true);
        }

        return to_route('admin.materi.show', $item)->with('status', $item->published_at ? 'Materi sudah diterbitkan.' : 'Draf materi tersimpan.');
    }

    private function deleteFiles(array $files): void
    {
        Storage::disk('local')->delete([
            ...array_column($files, 'path'),
            ...array_column(array_column($files, 'original'), 'path'),
        ]);
    }

    public function destroy(int $materi): RedirectResponse
    {
        [$files, $editorImages] = DB::transaction(function () use ($materi): array {
            $item = $this->materials()->lockForUpdate()->findOrFail($materi);
            $images = app(MaterialHtmlSanitizer::class)->extractEditorImageFiles($item->body);
            $item->delete();

            return [$item->cover ? [...$item->files, $item->cover] : $item->files, $images];
        });
        $this->deleteFiles($files);
        foreach ($editorImages as $imageFile) {
            if (! LearningMaterial::where('body', 'like', '%'.$imageFile.'%')->exists()) {
                Storage::disk('local')->delete('materi/editor-images/'.$imageFile);
            }
        }

        return to_route('admin.materi.index')->with('status', 'Materi sudah dihapus.');
    }
}
