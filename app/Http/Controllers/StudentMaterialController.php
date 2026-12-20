<?php

namespace App\Http\Controllers;

use App\Models\ExamAccess;
use App\Models\LearningMaterial;
use App\Models\StudentRegistration;
use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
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
                return to_route('student.login');
            }
            $request->attributes->set('learner', $entry->student->setRelation('registration', $entry));

            return $next($request);
        }];
    }

    private function student(): User
    {
        return request()->attributes->get('learner');
    }

    private function material(int $id): LearningMaterial
    {
        return $this->student()->kelas->publishedMaterials()->findOrFail($id);
    }

    public function index(): View
    {
        $siswa = $this->student();

        return view('siswa.materials', [
            'siswa' => $siswa,
            'examsOpen' => ExamAccess::isOpen(),
            'lessons' => $siswa->kelas->publishedMaterials()->with([
                'subject',
                'progress' => fn ($query) => $query->where('user_id', $siswa->id)
                    ->withCount(['visits' => fn ($visits) => $visits->whereColumn('material_pages.file_id', 'material_progress.file_id')]),
            ])
                ->get(['id', 'title', 'chapter', 'subchapter', 'mata_pelajaran_id', 'cover', 'body', 'youtube_id']),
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

        return view('siswa.material', compact('siswa', 'item', 'progress', 'positions') + ['examsOpen' => ExamAccess::isOpen()]);
    }

    public function file(int $id, string $file): StreamedResponse
    {
        return $this->material($id)->attachment($file);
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

    public function complete(int $id): RedirectResponse
    {
        $item = $this->material($id);
        $progress = $item->progress()->where('user_id', $this->student()->id)->firstOrFail();
        $progress->update(['completed_at' => $progress->completed_at ?? now(), 'last_opened_at' => now()]);

        return to_route('student.materials')->with('success', 'Materi sudah ditandai selesai.');
    }
}
