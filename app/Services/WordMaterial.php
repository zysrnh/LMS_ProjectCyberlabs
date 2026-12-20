<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;
use Throwable;

class WordMaterial
{
    public function isWord(array $file): bool
    {
        return in_array($file['type'], [
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ], true);
    }

    public function convert(array $source): array
    {
        $disk = Storage::disk('local');
        $folder = 'materi/conversions/'.Str::uuid();
        $extension = $source['type'] === 'application/msword' ? 'doc' : 'docx';
        $input = $folder.'/material.'.$extension;
        $output = $folder.'/material.pdf';
        $destination = 'materi/'.Str::uuid().'.pdf';

        try {
            if (! $disk->copy($source['path'], $input)) {
                throw new \RuntimeException('Word material unavailable.');
            }

            $binary = config('services.libreoffice.binary');
            if (! $binary && PHP_OS_FAMILY === 'Windows' && app()->environment('local', 'testing')) {
                $command = [
                    'powershell.exe', '-NoProfile', '-NonInteractive', '-WindowStyle', 'Hidden',
                    '-File', resource_path('word-to-pdf.ps1'), $disk->path($input), $disk->path($output),
                ];
            } else {
                $profile = str_replace('\\', '/', $disk->path($folder.'/profile'));
                $uri = 'file:///'.str_replace(['%2F', '%3A'], ['/', ':'], rawurlencode(ltrim($profile, '/')));
                $command = [
                    $binary ?: 'soffice', '-env:UserInstallation='.$uri, '--headless', '--norestore',
                    '--convert-to', 'pdf:writer_pdf_Export', '--outdir', $disk->path($folder), $disk->path($input),
                ];
            }

            (new Process($command))->setTimeout(60)->mustRun();
            if (! $disk->exists($output) || file_get_contents($disk->path($output), false, null, 0, 5) !== '%PDF-'
                || ! $disk->move($output, $destination)) {
                throw new \RuntimeException('No valid PDF produced.');
            }

            return [
                'path' => $destination, 'name' => pathinfo($source['name'], PATHINFO_FILENAME).'.pdf',
                'type' => 'application/pdf', 'original' => $source,
            ];
        } catch (Throwable $exception) {
            report($exception);
            $disk->delete($destination);
            throw ValidationException::withMessages(['uploads' => 'Konversi Word gagal. Pastikan dokumen bisa dibuka tanpa kata sandi, atau unggah versi PDF.']);
        } finally {
            $disk->deleteDirectory($folder);
        }
    }
}
