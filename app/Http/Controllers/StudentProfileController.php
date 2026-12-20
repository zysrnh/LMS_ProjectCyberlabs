<?php

namespace App\Http\Controllers;

use App\Models\ExamAccess;
use App\Models\StudentRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class StudentProfileController extends Controller
{
    private function registration(): ?StudentRegistration
    {
        if (! session('student_pin_id')) {
            return null;
        }

        $entry = StudentRegistration::with('student.kelas.paket')
            ->where('student_id', session('student_pin_id'))
            ->whereHas('student', fn ($query) => $query->where('role', 'siswa')->whereNotNull('kelas_id'))
            ->first();

        return $entry?->hasPinSession() ? $entry : null;
    }

    public function edit(): View|RedirectResponse
    {
        $entry = $this->registration();
        if (! $entry) {
            return to_route('student.login');
        }

        return view('siswa.profile', [
            'siswa' => $entry->student,
            'profile' => $entry->profile,
            'email' => $entry->notificationEmail(),
            'summary' => $entry->profileSummary(),
            'examsOpen' => ExamAccess::isOpen(),
        ]);
    }

    public function photo(): StreamedResponse
    {
        $path = $this->registration()?->profile['photo_path'] ?? null;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $entry = $this->registration();
        if (! $entry) {
            return to_route('student.login');
        }

        $fields = $request->validate([
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
            'remove_photo' => ['sometimes', 'boolean'],
            'nickname' => ['nullable', 'string', 'max:40'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before:'.now('Asia/Jakarta')->toDateString()],
            'gender' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{9,15}$/'],
            'address' => ['required', 'string', 'max:500'],
        ], [
            'photo.*' => 'Pilih foto JPG, PNG, atau WebP maksimal 2 MB dan 6000 × 6000 piksel.',
            'nickname.*' => 'Nama panggilan maksimal 40 karakter.',
            'birth_place.*' => 'Tempat lahir maksimal 100 karakter.',
            'birth_date.*' => 'Pilih tanggal lahir sebelum hari ini.',
            'gender.*' => 'Pilih jenis kelamin.',
            'phone.*' => 'Masukkan 9–15 angka nomor WhatsApp tanpa spasi.',
            'address.*' => 'Isi alamat tempat tinggal, maksimal 500 karakter.',
        ]);

        $previous = $entry->profile['photo_path'] ?? null;
        $path = $previous;
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('student-photos', 'local');
            if (! $path) {
                return back()->withInput()->withErrors(['photo' => 'Foto belum tersimpan. Silakan coba lagi.']);
            }
        } elseif ($request->boolean('remove_photo')) {
            $path = null;
        }

        unset($fields['photo'], $fields['remove_photo']);
        $fields['photo_path'] = $path;
        try {
            $entry->update(['profile' => array_replace($entry->profile ?? [], $fields)]);
        } catch (\Throwable $error) {
            if ($path && $path !== $previous) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }

        if ($previous && $path !== $previous) {
            Storage::disk('local')->delete($previous);
        }

        return to_route('student.profile')->with('success', 'Profilmu sudah tersimpan.');
    }
}
