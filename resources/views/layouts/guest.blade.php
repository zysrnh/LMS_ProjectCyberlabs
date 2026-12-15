<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Masuk' }} — {{ config('app.name', 'LMS CSBI') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-csbi.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white font-sans text-[15px] leading-[1.6] text-gray-900 antialiased">
    <div class="flex min-h-screen flex-col items-center justify-center p-4 sm:p-8">
        <div class="w-full max-w-[380px] rounded-lg border border-gray-200 bg-white p-6 sm:p-8">
            <div class="mb-6 flex items-center gap-3">
                <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-10 w-auto object-contain">
                <div>
                    <p class="text-[14px] font-semibold text-navy-900">PKBM CSBI</p>
                    <p class="text-[12px] text-gray-500">LMS Penilaian Akhir Semester</p>
                </div>
            </div>
            {{ $slot }}
        </div>
    </div>
</body>
</html>
