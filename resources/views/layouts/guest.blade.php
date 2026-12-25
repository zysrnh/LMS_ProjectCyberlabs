<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Masuk' }} — {{ config('app.name', 'LMS CSBI') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/symbol.svg?v=kit2') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    x-data="{ mx: 0, my: 0 }"
    @mousemove.window="mx = ($event.clientX / window.innerWidth - 0.5) * 26; my = ($event.clientY / window.innerHeight - 0.5) * 26"
    class="relative min-h-screen overflow-x-hidden bg-[#F7F9FC] font-sans text-[15px] leading-[1.6] text-gray-900 antialiased"
>
    {{-- Dekorasi pastel flat + gerak interaktif --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div
            class="absolute -left-16 -top-16 h-60 w-60 rounded-full bg-[#FFD6B3]/55 transition-transform duration-500 ease-out"
            :style="`transform: translate3d(${mx * 0.4}px, ${my * 0.4}px, 0)`"
        ></div>
        <div
            class="absolute -right-20 top-8 h-72 w-72 rounded-full bg-[#71A9DB]/25 transition-transform duration-500 ease-out"
            :style="`transform: translate3d(${-mx * 0.5}px, ${my * 0.5}px, 0)`"
        ></div>
        <div
            class="absolute -bottom-20 left-10 h-60 w-60 rounded-full bg-[#71A9DB]/20 transition-transform duration-500 ease-out"
            :style="`transform: translate3d(${mx * 0.35}px, ${-my * 0.35}px, 0)`"
        ></div>
        <div
            class="absolute -bottom-16 -right-12 h-56 w-56 rounded-full bg-[#FFBF6B]/30 transition-transform duration-500 ease-out"
            :style="`transform: translate3d(${-mx * 0.4}px, ${-my * 0.4}px, 0)`"
        ></div>

        {{-- Kiri atas: Planet pastel --}}
        <div
            class="hidden md:block absolute left-[14%] top-[24%] transition-transform duration-300 ease-out"
            :style="`transform: translate3d(${mx * 0.8}px, ${my * 0.8}px, 0)`"
        >
            <svg class="h-16 w-16 animate-float-slow" viewBox="0 0 64 64" fill="none">
                <circle cx="32" cy="32" r="15" fill="#FFD6B3"/>
                <ellipse cx="32" cy="32" rx="28" ry="9" transform="rotate(-18 32 32)" stroke="#3D80CB" stroke-width="3"/>
            </svg>
        </div>

        {{-- Kiri bawah: Buku bertumpuk --}}
        <div
            class="hidden lg:block absolute left-[16%] bottom-[22%] transition-transform duration-300 ease-out"
            :style="`transform: translate3d(${-mx * 0.7}px, ${my * 0.7}px, 0)`"
        >
            <svg class="h-20 w-24 animate-float-reverse" viewBox="0 0 110 90" fill="none">
                <rect x="10" y="54" width="84" height="18" rx="5" fill="#1860C3"/>
                <rect x="16" y="58" width="72" height="10" rx="3" fill="#71A9DB"/>
                <rect x="18" y="34" width="80" height="18" rx="5" fill="#FFBF6B"/>
                <rect x="24" y="38" width="68" height="10" rx="3" fill="#FFD6B3"/>
                <circle cx="88" cy="18" r="6" fill="#71A9DB"/>
            </svg>
        </div>

        {{-- Kanan atas: Bintang berkilau --}}
        <div
            class="hidden md:block absolute right-[16%] top-[22%] transition-transform duration-300 ease-out"
            :style="`transform: translate3d(${-mx * 0.9}px, ${my * 0.9}px, 0)`"
        >
            <svg class="h-10 w-10 animate-twinkle text-[#FFBF6B]" viewBox="0 0 36 36" fill="currentColor">
                <path d="M18 0L22.2 13.8L36 18L22.2 22.2L18 36L13.8 22.2L0 18L13.8 13.8L18 0Z"/>
            </svg>
        </div>

        {{-- Kanan bawah: Pensil / Kartu geometris --}}
        <div
            class="hidden lg:block absolute right-[15%] bottom-[22%] transition-transform duration-300 ease-out"
            :style="`transform: translate3d(${mx * 0.75}px, ${-my * 0.75}px, 0)`"
        >
            <svg class="h-16 w-20 animate-float-slow" viewBox="0 0 80 64" fill="none">
                <rect x="12" y="14" width="44" height="36" rx="10" transform="rotate(-10 34 32)" fill="#EEF5FC" stroke="#71A9DB" stroke-width="2.5"/>
                <rect x="22" y="24" width="24" height="4" rx="2" transform="rotate(-10 34 26)" fill="#3D80CB"/>
                <rect x="24" y="33" width="16" height="4" rx="2" transform="rotate(-10 32 35)" fill="#71A9DB"/>
                <circle cx="60" cy="16" r="6" fill="#FFBF6B"/>
            </svg>
        </div>
    </div>

    <div class="relative z-10 flex min-h-screen flex-col items-center justify-center gap-6 px-4 py-8 sm:px-8">
        <div class="absolute right-4 top-4 sm:right-8 sm:top-8"><x-language-switcher/></div>
        {{-- Brand atas --}}
        <a href="{{ url('/') }}" class="animate-fade-up flex items-center justify-center">
            <img src="{{ asset('images/brand/primary-light.png?v=kit2') }}" alt="CSBI" class="h-24 w-auto object-contain sm:h-32">
        </a>

        {{-- Card utama --}}
        <div class="animate-fade-up relative z-20 w-full {{ isset($wide) ? 'max-w-[680px]' : 'max-w-[420px]' }} rounded-2xl border border-[#E5ECF6] bg-white p-7 shadow-sm transition-shadow duration-200 hover:shadow-md sm:p-9">
            {{ $slot }}
        </div>

        {{-- Footer --}}
        <footer class="relative z-0 text-center text-[12px] text-gray-500">
            Copyright &copy; {{ date('Y') }} CSBI Indonesia | Developed by <a href="https://cyberlabs.co.id" target="_blank" rel="noopener noreferrer" class="font-medium text-[#1860C3] hover:underline">CyberLabs</a>
        </footer>
    </div>
    <x-toast :message="request()->routeIs('login') ? session('status') : session('success')"/>
</body>
</html>
