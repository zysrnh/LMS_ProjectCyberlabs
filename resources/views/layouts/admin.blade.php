<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Admin' }} — {{ config('app.name', 'LMS CSBI') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-csbi.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white font-sans text-[15px] leading-[1.6] text-gray-900 antialiased">
    @php
        $user = auth()->user();
        $navItems = [
            ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'label' => 'Dashboard', 'roles' => ['admin', 'guru']],
            ['route' => 'admin.hasil.index', 'match' => 'admin.hasil.*', 'label' => 'Hasil ujian', 'roles' => ['admin', 'guru']],
            ['route' => 'admin.ujian.index', 'match' => 'admin.ujian.*', 'label' => 'Ujian & Soal', 'roles' => ['admin', 'guru']],
            ['route' => 'admin.paket.index', 'match' => 'admin.paket.*', 'label' => 'Paket & Kelas', 'roles' => ['admin']],
            ['route' => 'admin.siswa.index', 'match' => 'admin.siswa.*', 'label' => 'Siswa', 'roles' => ['admin']],
        ];
        $navItems = array_filter($navItems, fn ($item) => in_array($user->role, $item['roles'], true));
    @endphp

    <div class="flex min-h-screen flex-col lg:flex-row">
        {{-- Header mobile --}}
        <header class="border-b border-gray-200 bg-white px-4 py-3 lg:hidden">
            <div class="mb-2 flex items-center justify-between">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-7 w-auto object-contain">
                    <span class="text-[15px] font-semibold text-navy-900">LMS CSBI</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-[14px] text-gray-500 hover:text-navy-900">Keluar</button>
                </form>
            </div>
            <nav class="flex flex-wrap gap-3">
                @foreach ($navItems as $item)
                    <a
                        href="{{ route($item['route']) }}"
                        class="text-[14px] font-medium {{ request()->routeIs($item['match']) ? 'text-indigo-600' : 'text-gray-500' }}"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </header>

        {{-- Sidebar desktop --}}
        <aside class="hidden w-[200px] shrink-0 flex-col justify-between border-r border-gray-200 bg-white p-4 lg:flex">
            <div>
                <a href="{{ route('admin.dashboard') }}" class="mb-6 flex items-center gap-2.5 px-3 pt-2">
                    <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-8 w-auto object-contain">
                    <span class="text-[15px] font-semibold text-navy-900">LMS CSBI</span>
                </a>
                <nav class="space-y-1">
                    @foreach ($navItems as $item)
                        <a
                            href="{{ route($item['route']) }}"
                            class="block rounded px-3 py-2 text-[14px] font-medium transition duration-150 {{ request()->routeIs($item['match']) ? 'bg-indigo-50 text-indigo-600' : 'text-gray-500 hover:bg-gray-50 hover:text-navy-900' }}"
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="border-t border-gray-200 pt-4">
                <p class="truncate px-3 text-[13px] font-medium text-gray-900">{{ $user->name }}</p>
                <p class="mb-2 px-3 text-[12px] capitalize text-gray-500">{{ $user->role }}</p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-full rounded px-3 py-2 text-left text-[14px] text-gray-500 transition duration-150 hover:bg-gray-50 hover:text-navy-900 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                    >
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main content --}}
        <main class="flex-1 p-4 sm:p-8">
            <div class="mx-auto w-full max-w-admin">
                {{ $slot }}
            </div>
        </main>
    </div>

    @if (session('status'))
        <div
            x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 3000)"
            x-show="show"
            x-transition.opacity.duration.150ms
            class="fixed bottom-6 right-6 z-50 rounded bg-navy-900 px-4 py-2.5 text-[14px] font-medium text-white"
        >
            {{ session('status') }}
        </div>
    @endif
</body>
</html>
