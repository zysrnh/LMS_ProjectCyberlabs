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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen overflow-x-hidden bg-[#F7F9FC] font-sans text-[15px] leading-[1.6] text-gray-900 antialiased">
    {{-- Dekorasi pastel flat --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -left-16 -top-16 h-56 w-56 rounded-full bg-[#FFD6B3]/50"></div>
        <div class="absolute -right-20 top-10 h-64 w-64 rounded-full bg-[#71A9DB]/20"></div>
        <div class="absolute -bottom-20 left-12 h-52 w-52 rounded-full bg-[#71A9DB]/20"></div>
        <div class="absolute -bottom-16 -right-12 h-48 w-48 rounded-full bg-[#FFBF6B]/30"></div>

        {{-- Bintang & aksen geometris --}}
        <svg class="hidden sm:block absolute left-[12%] top-[28%] h-14 w-14 text-[#71A9DB]" viewBox="0 0 64 64" fill="none">
            <circle cx="32" cy="32" r="14" fill="#FFD6B3"/>
            <ellipse cx="32" cy="32" rx="28" ry="9" transform="rotate(-18 32 32)" stroke="#3D80CB" stroke-width="3"/>
        </svg>
        <svg class="hidden sm:block absolute right-[14%] top-[24%] h-9 w-9 text-[#FFBF6B]" viewBox="0 0 36 36" fill="currentColor">
            <path d="M18 0L22.2 13.8L36 18L22.2 22.2L18 36L13.8 22.2L0 18L13.8 13.8L18 0Z"/>
        </svg>
        <svg class="hidden sm:block absolute right-[11%] bottom-[22%] h-12 w-12" viewBox="0 0 48 48" fill="none">
            <rect x="10" y="10" width="28" height="28" rx="8" transform="rotate(15 24 24)" fill="#71A9DB" fill-opacity="0.35"/>
            <circle cx="36" cy="14" r="5" fill="#FFBF6B"/>
        </svg>
    </div>

    <div class="relative z-10 flex min-h-screen flex-col items-center justify-between px-4 py-8 sm:px-8">
        {{-- Brand atas --}}
        <a href="{{ url('/') }}" class="flex items-center gap-2.5">
            <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-9 w-auto object-contain">
            <span class="text-[16px] font-semibold tracking-tight text-[#1860C3]">PKBM CSBI</span>
        </a>

        {{-- Card utama --}}
        <div class="my-8 w-full max-w-[400px] rounded-2xl border border-[#E5ECF6] bg-white p-7 shadow-sm sm:p-9">
            {{ $slot }}
        </div>

        {{-- Footer --}}
        <p class="text-center text-[12px] text-gray-500">
            &copy; {{ date('Y') }} PKBM Citra Sarana Bahasa &amp; Informatika
        </p>
    </div>
</body>
</html>
