<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\ExamAccess;
use App\Models\Jawaban;
use App\Models\Kelas;
use App\Models\OpsiSoal;
use App\Models\Paket;
use App\Models\Soal;
use App\Models\StudentRegistration;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiswaUjianController extends Controller
{
    public function identitas(): View
    {
        $paketList = Paket::query()
            ->where('is_active', true)
            ->with(['kelas' => fn ($q) => $q->orderBy('nama')])
            ->orderBy('nama')
            ->get();

        $siswa = $this->currentSiswa();

        return view('siswa.identitas', [
            'paketList' => $paketList,
            'siswa' => $siswa,
        ]);
    }

    public function simpanIdentitas(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'paket_id' => ['required', 'exists:paket,id'],
            'kelas_id' => [
                'required',
                Rule::exists('kelas', 'id')->where('paket_id', $request->integer('paket_id')),
            ],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'paket_id.required' => 'Pilih paket terlebih dahulu.',
            'kelas_id.required' => 'Pilih kelas terlebih dahulu.',
            'kelas_id.exists' => 'Kelas tidak sesuai dengan paket yang dipilih.',
        ]);

        $name = preg_replace('/\s+/', ' ', trim($validated['name']));
        $kelasId = (int) $validated['kelas_id'];

        $siswa = User::query()
            ->where('role', 'siswa')
            ->where('kelas_id', $kelasId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->first();

        if (! $siswa) {
            if (StudentRegistration::whereNull('student_id')->where('kelas_id', $kelasId)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
                return back()->withInput()->withErrors(['name' => 'Pendaftaran masih menunggu persetujuan admin.']);
            }

            $siswa = User::create([
                'name' => $name,
                'role' => 'siswa',
                'kelas_id' => $kelasId,
                'password' => bcrypt(str()->random(16)),
            ]);
        }

        $entry = StudentRegistration::where('student_id', $siswa->id)->first();
        if ($entry && ! $entry->hasPinSession()) {
            return to_route($entry->pin_hash ? 'student.login' : 'student.activate')
                ->withInput(['name' => $entry->name]);
        }
        if (! $entry) {
            session()->forget(['student_pin_id', 'student_pin_version', 'student_activation']);
        }
        session()->regenerate(true);
        session(['siswa_id' => $siswa->id]);

        return to_route('student.dashboard');
    }

    public function gantiIdentitas(): RedirectResponse
    {
        $portal = session()->has('student_pin_id');
        session()->forget(['siswa_id', 'student_pin_id', 'student_pin_version', 'student_activation', 'student_class_id']);
        session()->regenerate(true);
        if ($portal) {
            return to_route('student.login');
        }

        return redirect()->route('ujian.identitas');
    }

    public function dashboard(): View|RedirectResponse
    {
        $siswa = $this->currentSiswa();
        if (! $siswa || ! $siswa->kelas_id) {
            return redirect()->guest(route('student.login'));
        }

        $siswa->load('kelas.paket');
        $activity = Attempt::where('user_id', $siswa->id)
            ->whereHas('ujian', fn ($query) => $query->where('kelas_id', $siswa->kelas_id))
            ->with('ujian.mataPelajaran')
            ->latest('updated_at')->get();
        foreach ($activity->where('status', 'berlangsung') as $attempt) {
            if ($attempt->ends_at && now()->gte($attempt->ends_at)) {
                $this->finalizeAttempt($attempt);
                $attempt->refresh();
            }
        }
        $ongoing = $activity->where('status', 'berlangsung');

        return view('siswa.dashboard', [
            'siswa' => $siswa,
            'availableClasses' => $siswa->all_packages_access && $siswa->registration?->hasPinSession()
                ? Kelas::with('paket')->whereHas('paket', fn ($query) => $query->where('is_active', true))->orderBy('paket_id')->orderBy('nama')->get()
                : collect(),
            'lessons' => $siswa->registration?->hasPinSession()
                ? $siswa->kelas->publishedMaterials()->with([
                    'subject',
                    'progress' => fn ($query) => $query->where('user_id', $siswa->id)
                        ->withCount(['visits' => fn ($visits) => $visits->whereColumn('material_pages.file_id', 'material_progress.file_id')]),
                ])
                    ->get(['id', 'title', 'chapter', 'subchapter', 'mata_pelajaran_id', 'cover'])
                : collect(),
            'profileSummary' => $siswa->registration?->profileSummary(),
            'ongoing' => $ongoing,
            'published' => $activity->where('is_published', true)->count(),
            'recent' => $activity->whereNotNull('submitted_at')->take(4),
            'examsOpen' => ExamAccess::isOpen(),
            'pointSummary' => app(\App\Services\LearningPointService::class)->studentSummary($siswa),
            'upcomingMeetings' => $siswa->registration?->hasPinSession()
                ? \App\Models\AttendanceSession::where('kelas_id', $siswa->kelas_id)
                    ->whereDate('scheduled_on', '>=', now('Asia/Jakarta')->toDateString())
                    ->with(['subject', 'teacher'])
                    ->orderBy('scheduled_on')
                    ->orderBy('starts_at')
                    ->take(3)
                    ->get()
                : collect(),
        ]);
    }

    public function mapel(): View|RedirectResponse
    {
        $siswa = $this->currentSiswa();
        if (! $siswa || ! $siswa->kelas_id) {
            return redirect()->route('ujian.identitas');
        }

        $siswa->load('kelas.paket');

        $ujianList = Ujian::query()
            ->where('kelas_id', $siswa->kelas_id)
            ->where('is_active', true)
            ->whereHas('soal')
            ->with(['mataPelajaran'])
            ->withCount([
                'soal as pg_count' => fn ($q) => $q->where('tipe', 'pg'),
                'soal as essay_count' => fn ($q) => $q->where('tipe', 'essay'),
                'soal as video_count' => fn ($q) => $q->where('tipe', 'video'),
            ])
            ->orderBy('urutan')
            ->orderBy('mata_pelajaran_id')
            ->get();

        $attempts = Attempt::query()
            ->where('user_id', $siswa->id)
            ->whereIn('ujian_id', $ujianList->pluck('id'))
            ->get()
            ->keyBy('ujian_id');

        foreach ($attempts as $attempt) {
            if ($attempt->status === 'berlangsung' && $attempt->ends_at && now()->gte($attempt->ends_at)) {
                $this->finalizeAttempt($attempt);
                $attempt->refresh();
            }
        }

        return view('siswa.mapel', [
            'siswa' => $siswa,
            'ujianList' => $ujianList,
            'attempts' => $attempts,
        ]);
    }

    public function nilai(): View|RedirectResponse
    {
        $siswa = $this->currentSiswa();
        if (! $siswa || ! $siswa->kelas_id) {
            return redirect()->route('ujian.identitas');
        }

        $siswa->load('kelas.paket');

        $attempts = Attempt::query()
            ->where('user_id', $siswa->id)
            ->with([
                'ujian.mataPelajaran',
                'ujian.soal' => fn ($q) => $q->where('tipe', 'video')->select(['id', 'ujian_id', 'pertanyaan', 'urutan'])->orderBy('urutan'),
                'jawaban' => fn ($q) => $q->select(['id', 'attempt_id', 'soal_id', 'file_path']),
            ])
            ->orderByDesc('updated_at')
            ->get();

        return view('siswa.nilai', [
            'siswa' => $siswa,
            'attempts' => $attempts,
        ]);
    }

    public function mulai(Ujian $ujian): RedirectResponse
    {
        $siswa = $this->currentSiswa();
        if (! $siswa || ! $siswa->kelas_id) {
            return redirect()->route('ujian.identitas');
        }

        if (! $ujian->is_active || $ujian->kelas_id !== $siswa->kelas_id) {
            abort(403, 'Ujian tidak tersedia untuk kelas Anda.');
        }

        // Pastikan ujian dikerjakan berurutan sesuai urutan yang diatur guru
        $orderedUjians = Ujian::query()
            ->where('kelas_id', $siswa->kelas_id)
            ->where('is_active', true)
            ->whereHas('soal')
            ->with('mataPelajaran')
            ->orderBy('urutan')
            ->orderBy('mata_pelajaran_id')
            ->get();

        $doneUjianIds = Attempt::query()
            ->where('user_id', $siswa->id)
            ->whereIn('status', ['selesai', 'menunggu_penilaian'])
            ->pluck('ujian_id')
            ->flip();

        $firstPending = $orderedUjians->first(fn ($u) => ! $doneUjianIds->has($u->id));
        if ($firstPending && $firstPending->id !== $ujian->id) {
            return redirect()
                ->route('ujian.mapel')
                ->with('error', 'Selesaikan ujian ' . $firstPending->mataPelajaran->nama . ' terlebih dahulu sesuai urutan.');
        }

        $attempt = Attempt::firstOrCreate(
            [
                'user_id' => $siswa->id,
                'ujian_id' => $ujian->id,
            ],
            [
                'started_at' => now(),
                'ends_at' => now()->addMinutes($ujian->durasi_menit),
                'status' => 'berlangsung',
            ]
        );

        if ($attempt->status !== 'berlangsung') {
            return redirect()->route('ujian.mapel');
        }

        if ($attempt->ends_at && now()->gte($attempt->ends_at)) {
            $this->finalizeAttempt($attempt);

            return redirect()->route('ujian.selesai.view', $attempt);
        }

        return redirect()->route('ujian.kerjakan', $attempt);
    }

    public function kerjakan(Attempt $attempt): View|RedirectResponse
    {
        $siswa = $this->currentSiswa();
        if (! $siswa || $attempt->user_id !== $siswa->id) {
            return redirect()->route('ujian.identitas');
        }

        if ($attempt->status !== 'berlangsung') {
            return redirect()->route('ujian.selesai.view', $attempt);
        }

        if ($attempt->ends_at && now()->gte($attempt->ends_at)) {
            $this->finalizeAttempt($attempt);

            return redirect()->route('ujian.selesai.view', $attempt);
        }

        $attempt->load([
            'ujian.mataPelajaran',
            'ujian.kelas',
            'ujian.paket',
            'ujian.soal' => fn ($q) => $q->where('tipe', 'video')->select(['id', 'ujian_id', 'pertanyaan', 'urutan'])->orderBy('urutan'),
            'jawaban' => fn ($q) => $q->select(['id', 'attempt_id', 'soal_id', 'file_path']),
        ]);

        // Never send kunci, pembahasan, or is_benar to the student browser
        $soalList = Soal::query()
            ->where('ujian_id', $attempt->ujian_id)
            ->select(['id', 'ujian_id', 'tipe', 'pertanyaan', 'bobot', 'urutan'])
            ->with(['opsi' => fn ($q) => $q->select(['id', 'soal_id', 'label', 'teks'])->orderBy('label')])
            ->orderByRaw("CASE tipe WHEN 'pg' THEN 1 WHEN 'essay' THEN 2 WHEN 'video' THEN 3 ELSE 4 END")
            ->orderBy('urutan')
            ->get();

        $jawabanList = Jawaban::query()
            ->where('attempt_id', $attempt->id)
            ->get(['soal_id', 'opsi_id', 'teks', 'file_path', 'is_ragu'])
            ->keyBy('soal_id');

        $questionsPayload = $soalList->map(function ($soal) use ($jawabanList) {
            $j = $jawabanList->get($soal->id);

            return [
                'id' => $soal->id,
                'urutan' => $soal->urutan,
                'tipe' => $soal->tipe,
                'pertanyaan' => $soal->pertanyaan,
                'opsi' => $soal->opsi->map(fn ($o) => [
                    'id' => $o->id,
                    'label' => $o->label,
                    'teks' => $o->teks,
                ])->values(),
                'opsi_id' => $j?->opsi_id,
                'teks' => $j?->teks ?? '',
                'file_url' => $j?->file_path ? asset('storage/'.$j->file_path) : null,
                'is_ragu' => (bool) ($j?->is_ragu ?? false),
            ];
        })->values();

        $remainingSeconds = max(0, (int) now()->diffInSeconds($attempt->ends_at, false));

        return view('siswa.kerjakan', [
            'siswa' => $siswa,
            'attempt' => $attempt,
            'questions' => $questionsPayload,
            'remainingSeconds' => $remainingSeconds,
        ]);
    }

    public function simpanJawaban(Request $request, Attempt $attempt): JsonResponse
    {
        $siswa = $this->currentSiswa();
        if (! $siswa || $attempt->user_id !== $siswa->id) {
            return response()->json(['message' => 'Sesi siswa tidak valid.'], 403);
        }

        if (! in_array($attempt->status, ['berlangsung', 'menunggu_penilaian'], true)) {
            return response()->json(['message' => 'Ujian sudah selesai dinilai.'], 409);
        }

        if ($attempt->status === 'berlangsung' && $attempt->ends_at && now()->gte($attempt->ends_at)) {
            $this->finalizeAttempt($attempt);
            $attempt->refresh();
            if ($attempt->status !== 'menunggu_penilaian') {
                return response()->json(['message' => 'Waktu ujian habis.', 'expired' => true], 409);
            }
        }

        $validated = $request->validate([
            'soal_id' => [
                'required',
                Rule::exists('soal', 'id')->where('ujian_id', $attempt->ujian_id),
            ],
            'opsi_id' => ['nullable', 'integer'],
            'teks' => ['nullable', 'string'],
            'is_ragu' => ['sometimes', 'boolean'],
        ]);

        if (! empty($validated['opsi_id'])) {
            $validOpsi = OpsiSoal::where('id', $validated['opsi_id'])
                ->where('soal_id', $validated['soal_id'])
                ->exists();

            if (! $validOpsi) {
                return response()->json(['message' => 'Opsi tidak valid untuk soal ini.'], 422);
            }
        }

        Jawaban::updateOrCreate(
            [
                'attempt_id' => $attempt->id,
                'soal_id' => $validated['soal_id'],
            ],
            [
                'opsi_id' => $validated['opsi_id'] ?? null,
                'teks' => $validated['teks'] ?? null,
                'is_ragu' => (bool) ($validated['is_ragu'] ?? false),
            ]
        );

        return response()->json([
            'ok' => true,
            'saved_at' => now()->toIso8601String(),
        ]);
    }

    public function uploadVideo(Request $request, Attempt $attempt): JsonResponse
    {
        $siswa = $this->currentSiswa();
        if (! $siswa || $attempt->user_id !== $siswa->id) {
            return response()->json(['message' => 'Sesi siswa tidak valid.'], 403);
        }

        if (! in_array($attempt->status, ['berlangsung', 'menunggu_penilaian'], true)) {
            return response()->json(['message' => 'Ujian sudah selesai dinilai.'], 409);
        }

        if ($attempt->status === 'berlangsung' && $attempt->ends_at && now()->gte($attempt->ends_at)) {
            $this->finalizeAttempt($attempt);
            $attempt->refresh();
            if ($attempt->status !== 'menunggu_penilaian') {
                return response()->json(['message' => 'Waktu ujian habis.', 'expired' => true], 409);
            }
        }

        $validated = $request->validate([
            'soal_id' => [
                'required',
                Rule::exists('soal', 'id')->where('ujian_id', $attempt->ujian_id)->where('tipe', 'video'),
            ],
            'video' => ['required', 'file', 'mimetypes:video/mp4,video/quicktime,video/webm,video/x-m4v,video/x-matroska,video/3gpp,video/3gpp2', 'max:102400'],
        ], [
            'video.required' => 'Pilih file video terlebih dahulu.',
            'video.mimetypes' => 'Format video harus MP4, MOV, MKV, WEBM, M4V, atau 3GP.',
            'video.max' => 'Ukuran video maksimal 100 MB.',
        ]);

        $existing = Jawaban::where('attempt_id', $attempt->id)
            ->where('soal_id', $validated['soal_id'])
            ->first();

        if ($existing && $existing->file_path) {
            Storage::disk('public')->delete($existing->file_path);
        }

        $path = $request->file('video')->store("jawaban-video/{$attempt->id}", 'public');

        Jawaban::updateOrCreate(
            [
                'attempt_id' => $attempt->id,
                'soal_id' => $validated['soal_id'],
            ],
            [
                'file_path' => $path,
            ]
        );

        return response()->json([
            'ok' => true,
            'file_url' => asset('storage/'.$path),
        ]);
    }

    public function submitUjian(Request $request, Attempt $attempt): RedirectResponse|JsonResponse
    {
        $siswa = $this->currentSiswa();
        if (! $siswa || $attempt->user_id !== $siswa->id) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi siswa tidak valid.'], 403);
            }

            return redirect()->route('ujian.identitas');
        }

        if ($attempt->status === 'berlangsung') {
            $this->finalizeAttempt($attempt);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => route('ujian.selesai.view', $attempt),
            ]);
        }

        return redirect()->route('ujian.selesai.view', $attempt);
    }

    public function selesaiView(Attempt $attempt): View|RedirectResponse
    {
        $siswa = $this->currentSiswa();
        if (! $siswa || $attempt->user_id !== $siswa->id) {
            return redirect()->route('ujian.identitas');
        }

        $attempt->load([
            'ujian.mataPelajaran',
            'ujian.kelas',
            'ujian.paket',
            'ujian.soal' => fn ($q) => $q->where('tipe', 'video')->select(['id', 'ujian_id', 'pertanyaan', 'urutan'])->orderBy('urutan'),
            'jawaban' => fn ($q) => $q->select(['id', 'attempt_id', 'soal_id', 'file_path']),
        ]);

        return view('siswa.selesai', [
            'siswa' => $siswa,
            'attempt' => $attempt,
        ]);
    }

    private function currentSiswa(): ?User
    {
        $siswaId = session('siswa_id');
        if (! $siswaId) {
            return null;
        }

        $entry = StudentRegistration::where('student_id', $siswaId)->first();
        if ($entry && ! $entry->hasPinSession()) {
            session()->forget(['siswa_id', 'student_pin_id', 'student_pin_version']);
            return null;
        }

        $student = User::where('id', $siswaId)->where('role', 'siswa')->first();
        $student?->setRelation('registration', $entry);

        return $student?->withStudentClassContext();
    }

    private function finalizeAttempt(Attempt $attempt): void
    {
        DB::transaction(function () use ($attempt) {
            $locked = Attempt::where('id', $attempt->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'berlangsung') {
                return;
            }

            $locked->load(['ujian.soal', 'jawaban.opsi']);
            $jawabanBySoal = $locked->jawaban->keyBy('soal_id');

            $nilaiPg = 0.0;
            foreach ($locked->ujian->soal->where('tipe', 'pg') as $soalPg) {
                $jawab = $jawabanBySoal->get($soalPg->id);
                if ($jawab && $jawab->opsi && $jawab->opsi->is_benar) {
                    $nilaiPg += (float) $soalPg->bobot;
                }
            }

            $adaManual = $locked->ujian->soal->whereIn('tipe', ['essay', 'video'])->isNotEmpty();
            $totalBobot = (float) $locked->ujian->soal->sum('bobot');
            $nilaiAkhir = $totalBobot > 0 ? round(($nilaiPg / $totalBobot) * 100, 2) : 0.0;

            $locked->update([
                'submitted_at' => now(),
                'status' => $adaManual ? 'menunggu_penilaian' : 'selesai',
                'nilai_pg' => $nilaiPg,
                'nilai_akhir' => $nilaiAkhir,
            ]);

            app(\App\Services\LearningPointService::class)->awardExamCompleted((int) $locked->user_id, $locked->ujian, $locked->submitted_at);
        });
    }
}
