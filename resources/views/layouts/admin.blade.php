<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Admin' }} — {{ config('app.name', 'LMS CSBI') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-csbi.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F7F9FC] font-sans text-[15px] leading-[1.6] text-gray-900 antialiased">
    @php
        $user = auth()->user();
        $navItems = [
            ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'roles' => ['admin', 'guru']],
            ['route' => 'admin.hasil.index', 'match' => 'admin.hasil.*', 'label' => 'Hasil ujian', 'icon' => 'hasil', 'roles' => ['admin', 'guru']],
            ['route' => 'admin.ujian.index', 'match' => 'admin.ujian.*', 'label' => 'Ujian & Soal', 'icon' => 'ujian', 'roles' => ['admin', 'guru']],
            ['route' => 'admin.paket.index', 'match' => 'admin.paket.*', 'label' => 'Paket & Kelas', 'icon' => 'paket', 'roles' => ['admin']],
            ['route' => 'admin.siswa.index', 'match' => 'admin.siswa.*', 'label' => 'Daftar Siswa', 'icon' => 'siswa', 'roles' => ['admin', 'guru']],
        ];
        $navItems = array_filter($navItems, fn ($item) => in_array($user->role, $item['roles'], true));

        $today = now()->locale('id');
        $monthStart = $today->copy()->startOfMonth();
        $daysInMonth = $today->daysInMonth;
        $leadingBlanks = $monthStart->dayOfWeekIso - 1;
        $reminders = \App\Models\Attempt::with(['user', 'ujian.mataPelajaran', 'ujian.kelas'])
            ->where('status', 'menunggu_penilaian')
            ->latest('id')
            ->take(3)
            ->get();
        $sidebarPakets = \App\Models\Paket::orderBy('id')->get(['id', 'nama']);
        $initial = strtoupper(mb_substr($user->name, 0, 1));
    @endphp

    <div
        x-data="{
            sidebarCollapsed: localStorage.getItem('lms_sidebar_collapsed') === '1',
            hasilMenuOpen: {{ request()->routeIs('admin.hasil.*') ? 'true' : 'false' }},
            ujianMenuOpen: {{ request()->routeIs('admin.ujian.*') ? 'true' : 'false' }},
            mx: 0,
            my: 0,
            toggleSidebar() {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                localStorage.setItem('lms_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
            }
        }"
        @mousemove.window="mx = ($event.clientX / window.innerWidth - 0.5) * 20; my = ($event.clientY / window.innerHeight - 0.5) * 20"
        class="flex min-h-screen flex-col lg:h-screen lg:flex-row lg:overflow-hidden"
    >
        {{-- Header mobile --}}
        <header class="border-b border-[#E5ECF6] bg-white px-4 py-3 lg:hidden">
            <div class="mb-3 flex items-center justify-between">
                <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center">
                    <img src="{{ asset('images/logo-csbi.png') }}" alt="CSBI" class="h-9 w-auto object-contain">
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-[#F7F9FC] px-3 py-1.5 text-[13px] font-medium text-gray-600 hover:bg-red-50 hover:text-red-600">
                        Keluar
                    </button>
                </form>
            </div>
            <nav class="flex flex-wrap gap-2">
                @foreach ($navItems as $item)
                    <a
                        href="{{ route($item['route']) }}"
                        class="rounded-lg px-2.5 py-1 text-[13px] font-medium transition {{ request()->routeIs($item['match']) ? 'bg-[#EEF5FC] text-[#1860C3]' : 'text-gray-600 hover:bg-[#F7F9FC] hover:text-[#1860C3]' }}"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </header>

        {{-- Sidebar desktop putih bersih --}}
        <aside
            :class="sidebarCollapsed ? 'w-[78px] px-3' : 'w-[228px] px-4'"
            class="relative hidden shrink-0 flex-col justify-between overflow-hidden border-r border-[#E5ECF6] bg-white py-5 text-gray-700 transition-all duration-300 ease-in-out lg:flex"
        >
            {{-- Ornamen halus background sidebar --}}
            <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
                <div class="absolute -left-10 -top-10 h-32 w-32 rounded-full bg-[#EEF5FC]/80"></div>
                <div class="absolute -right-8 top-1/3 h-20 w-20 rounded-full border border-[#71A9DB]/20 bg-[#F7F9FC]/60"></div>
                <div class="absolute left-6 bottom-24 h-2.5 w-2.5 rounded-full bg-[#FFBF6B]/35"></div>
                <div class="absolute -bottom-10 -right-10 h-36 w-36 rounded-full bg-[#EEF5FC]/70"></div>
                <div class="absolute bottom-14 left-10 h-14 w-14 rounded-2xl border border-[#E5ECF6]/80 rotate-12"></div>
            </div>

            <div class="relative z-10">
                {{-- Header logo rata tengah + tombol collapse --}}
                <div
                    :class="sidebarCollapsed ? 'flex-col gap-3' : 'relative justify-center'"
                    class="mb-7 flex items-center px-1"
                >
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center justify-center">
                        <img
                            src="{{ asset('images/logo-csbi.png') }}"
                            alt="CSBI"
                            :class="sidebarCollapsed ? 'h-9' : 'h-12'"
                            class="w-auto object-contain transition-all duration-300"
                        >
                    </a>

                    <button
                        type="button"
                        @click="toggleSidebar()"
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-[#E5ECF6] bg-[#F7F9FC] text-gray-500 transition-all duration-200 hover:border-[#71A9DB] hover:bg-[#EEF5FC] hover:text-[#1860C3] focus:outline-none"
                        :class="sidebarCollapsed ? 'rotate-180' : 'absolute right-0 top-1/2 -translate-y-1/2'"
                        :title="sidebarCollapsed ? 'Buka sidebar' : 'Tutup sidebar'"
                        aria-label="Toggle sidebar"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/>
                        </svg>
                    </button>
                </div>

                <nav class="space-y-1">
                    @foreach ($navItems as $item)
                        @php $isActive = request()->routeIs($item['match']); @endphp

                        @if (in_array($item['icon'], ['hasil', 'ujian'], true))
                            @php
                                $menuKey = $item['icon'] === 'hasil' ? 'hasilMenuOpen' : 'ujianMenuOpen';
                                $allLabel = $item['icon'] === 'hasil' ? 'Semua hasil' : 'Semua ujian';
                            @endphp
                            <div>
                                <button
                                    type="button"
                                    @click="if (sidebarCollapsed) { window.location.href = '{{ route($item['route']) }}'; } else { {{ $menuKey }} = !{{ $menuKey }}; }"
                                    title="{{ $item['label'] }}"
                                    :class="sidebarCollapsed ? 'justify-center px-0' : 'justify-between px-3.5'"
                                    class="relative flex w-full items-center rounded-xl py-2.5 text-[14px] transition-all duration-200 {{ $isActive ? 'bg-[#EEF5FC] font-semibold text-[#1860C3]' : 'font-medium text-gray-600 hover:bg-[#F7F9FC] hover:text-[#1860C3]' }}"
                                >
                                    @if ($isActive)
                                        <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#1860C3]"></span>
                                    @endif

                                    <span class="flex items-center gap-3">
                                        @if ($item['icon'] === 'hasil')
                                            <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        @else
                                            <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/>
                                            </svg>
                                        @endif
                                        <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate whitespace-nowrap">{{ $item['label'] }}</span>
                                    </span>

                                    <svg
                                        x-show="!sidebarCollapsed"
                                        class="h-3.5 w-3.5 shrink-0 transition-transform duration-200"
                                        :class="{{ $menuKey }} ? 'rotate-180' : ''"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="2.2"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                                    </svg>
                                </button>

                                <div
                                    x-show="{{ $menuKey }} && !sidebarCollapsed"
                                    x-cloak
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 -translate-y-1"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 translate-y-0"
                                    x-transition:leave-end="opacity-0 -translate-y-1"
                                    class="ml-5 mt-1.5 space-y-1 border-l border-[#E5ECF6] pl-3"
                                >
                                    <a
                                        href="{{ route($item['route']) }}"
                                        class="flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-[13px] transition {{ $isActive && !request('paket_id') ? 'bg-[#EEF5FC] font-semibold text-[#1860C3]' : 'text-gray-500 hover:bg-[#F7F9FC] hover:text-[#1860C3]' }}"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full {{ $isActive && !request('paket_id') ? 'bg-[#1860C3]' : 'bg-gray-300' }}"></span>
                                        <span>{{ $allLabel }}</span>
                                    </a>
                                    @foreach ($sidebarPakets as $paket)
                                        @php $paketActive = $isActive && (string) request('paket_id') === (string) $paket->id; @endphp
                                        <a
                                            href="{{ route($item['route'], ['paket_id' => $paket->id]) }}"
                                            class="flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-[13px] transition {{ $paketActive ? 'bg-[#EEF5FC] font-semibold text-[#1860C3]' : 'text-gray-500 hover:bg-[#F7F9FC] hover:text-[#1860C3]' }}"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full {{ $paketActive ? 'bg-[#1860C3]' : 'bg-gray-300' }}"></span>
                                            <span>{{ $paket->nama }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <a
                                href="{{ route($item['route']) }}"
                                title="{{ $item['label'] }}"
                                :class="sidebarCollapsed ? 'justify-center px-0' : 'px-3.5'"
                                class="relative flex items-center gap-3 rounded-xl py-2.5 text-[14px] transition-all duration-200 {{ $isActive ? 'bg-[#EEF5FC] font-semibold text-[#1860C3]' : 'font-medium text-gray-600 hover:bg-[#F7F9FC] hover:text-[#1860C3]' }}"
                            >
                                @if ($isActive)
                                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#1860C3]"></span>
                                @endif

                                @if ($item['icon'] === 'dashboard')
                                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>
                                    </svg>
                                @elseif ($item['icon'] === 'ujian')
                                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/>
                                    </svg>
                                @elseif ($item['icon'] === 'paket')
                                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z"/>
                                    </svg>
                                @else
                                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>
                                    </svg>
                                @endif

                                <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate whitespace-nowrap">{{ $item['label'] }}</span>
                            </a>
                        @endif
                    @endforeach
                </nav>
            </div>

            <div class="relative z-10 space-y-1 border-t border-[#E5ECF6] pt-3">
                <a
                    href="{{ route('profile.edit') }}"
                    title="Profil Akun"
                    :class="sidebarCollapsed ? 'justify-center px-0' : 'px-3.5'"
                    class="relative flex items-center gap-2.5 rounded-xl py-2.5 text-[14px] transition duration-150 {{ request()->routeIs('profile.*') ? 'bg-[#EEF5FC] font-semibold text-[#1860C3]' : 'font-medium text-gray-600 hover:bg-[#F7F9FC] hover:text-[#1860C3]' }}"
                >
                    @if (request()->routeIs('profile.*'))
                        <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#1860C3]"></span>
                    @endif
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="whitespace-nowrap">Profil Akun</span>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        title="Keluar"
                        :class="sidebarCollapsed ? 'justify-center px-0' : 'px-3.5'"
                        class="flex w-full items-center gap-2.5 rounded-xl py-2.5 text-left text-[14px] font-medium text-gray-500 transition duration-150 hover:bg-red-50 hover:text-red-600 focus:outline-none"
                    >
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                        </svg>
                        <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="whitespace-nowrap">Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main content + ornamen terbang pastel --}}
        <main class="relative min-w-0 flex-1 overflow-x-hidden p-4 sm:p-6 lg:flex lg:h-full lg:flex-col lg:overflow-y-auto lg:p-6">
            {{-- Ornamen background terbang --}}
            <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
                <div
                    class="absolute -right-14 -top-14 h-44 w-44 rounded-full bg-[#71A9DB]/15 transition-transform duration-500 ease-out"
                    :style="`transform: translate3d(${-mx * 0.4}px, ${my * 0.4}px, 0)`"
                ></div>
                <div
                    class="absolute -bottom-16 -left-12 h-48 w-48 rounded-full bg-[#FFD6B3]/35 transition-transform duration-500 ease-out"
                    :style="`transform: translate3d(${mx * 0.4}px, ${-my * 0.4}px, 0)`"
                ></div>

                <div
                    class="hidden md:block absolute right-12 top-16 opacity-60 transition-transform duration-300 ease-out"
                    :style="`transform: translate3d(${-mx * 0.7}px, ${my * 0.7}px, 0)`"
                >
                    <svg class="h-8 w-8 animate-twinkle text-[#FFBF6B]" viewBox="0 0 36 36" fill="currentColor">
                        <path d="M18 0L22.2 13.8L36 18L22.2 22.2L18 36L13.8 22.2L0 18L13.8 13.8L18 0Z"/>
                    </svg>
                </div>

                <div
                    class="hidden md:block absolute left-10 bottom-14 opacity-60 transition-transform duration-300 ease-out"
                    :style="`transform: translate3d(${mx * 0.65}px, ${-my * 0.65}px, 0)`"
                >
                    <svg class="h-12 w-12 animate-float-slow" viewBox="0 0 64 64" fill="none">
                        <circle cx="32" cy="32" r="13" fill="#FFD6B3"/>
                        <ellipse cx="32" cy="32" rx="25" ry="8" transform="rotate(-18 32 32)" stroke="#71A9DB" stroke-width="2.5"/>
                    </svg>
                </div>

                <div
                    class="hidden lg:block absolute right-1/3 bottom-6 opacity-50 transition-transform duration-300 ease-out"
                    :style="`transform: translate3d(${-mx * 0.5}px, ${-my * 0.5}px, 0)`"
                >
                    <svg class="h-10 w-12 animate-float-reverse" viewBox="0 0 80 64" fill="none">
                        <rect x="12" y="14" width="44" height="36" rx="10" transform="rotate(-10 34 32)" fill="#EEF5FC" stroke="#71A9DB" stroke-width="2.5"/>
                        <circle cx="60" cy="16" r="5" fill="#FFBF6B"/>
                    </svg>
                </div>

                {{-- Ornamen tambahan --}}
                <div
                    class="hidden md:block absolute left-14 top-10 opacity-45 transition-transform duration-500 ease-out"
                    :style="`transform: translate3d(${mx * 0.45}px, ${my * 0.45}px, 0)`"
                >
                    <svg class="h-10 w-10 animate-float-slow" viewBox="0 0 48 48" fill="none">
                        <circle cx="24" cy="24" r="16" stroke="#71A9DB" stroke-width="2" stroke-dasharray="5 5"/>
                        <circle cx="24" cy="24" r="5" fill="#FFD6B3"/>
                    </svg>
                </div>

                <div
                    class="hidden lg:block absolute left-1/3 top-4 opacity-50 transition-transform duration-300 ease-out"
                    :style="`transform: translate3d(${-mx * 0.35}px, ${my * 0.35}px, 0)`"
                >
                    <svg class="h-6 w-14 animate-float-reverse" viewBox="0 0 64 28" fill="none">
                        <circle cx="10" cy="14" r="4" fill="#71A9DB" fill-opacity="0.45"/>
                        <circle cx="28" cy="10" r="2.5" fill="#FFBF6B" fill-opacity="0.7"/>
                        <circle cx="46" cy="18" r="3.5" fill="#71A9DB" fill-opacity="0.35"/>
                    </svg>
                </div>

                <div
                    class="hidden md:block absolute left-6 top-1/2 opacity-50 transition-transform duration-300 ease-out"
                    :style="`transform: translate3d(${mx * 0.55}px, ${-my * 0.55}px, 0)`"
                >
                    <svg class="h-6 w-6 animate-twinkle text-[#71A9DB]" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 1L14.6 9.4L23 12L14.6 14.6L12 23L9.4 14.6L1 12L9.4 9.4L12 1Z"/>
                    </svg>
                </div>

                <div
                    class="hidden md:block absolute right-10 bottom-12 opacity-45 transition-transform duration-500 ease-out"
                    :style="`transform: translate3d(${-mx * 0.55}px, ${-my * 0.55}px, 0)`"
                >
                    <div class="h-16 w-16 rounded-full border-2 border-dashed border-[#71A9DB]/40"></div>
                </div>
            </div>

            <div class="relative z-10 mx-auto flex w-full max-w-5xl flex-1 flex-col lg:min-h-0">
                {{-- Top bar tanggal --}}
                <div class="mb-4 flex shrink-0 items-center justify-between">
                    <div class="text-[13px] font-medium text-gray-500">
                        {{ $today->translatedFormat('l, d F Y') }}
                    </div>
                    <div class="flex items-center gap-2 xl:hidden">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[#EEF5FC] text-[13px] font-semibold text-[#1860C3]">
                            {{ $initial }}
                        </span>
                        <span class="text-[13px] font-medium text-gray-800">{{ $user->name }}</span>
                    </div>
                </div>

                {{ $slot }}

                <footer class="mt-3 shrink-0 text-center text-[11px] text-gray-400">
                    Copyright &copy; {{ date('Y') }} CSBI Indonesia | Developed by <a href="https://cyberlabs.co.id" target="_blank" rel="noopener noreferrer" class="font-medium text-[#1860C3] hover:underline">CyberLabs</a>
                </footer>
            </div>
        </main>

        {{-- Right panel --}}
        <aside class="hidden w-[280px] shrink-0 flex-col justify-between gap-3.5 border-l border-[#E5ECF6] bg-white p-4 xl:flex xl:h-full xl:overflow-hidden">
            {{-- Profile --}}
            <div class="flex flex-col items-center rounded-2xl bg-[#F7F9FC] p-3 text-center">
                <div class="flex h-11 w-11 items-center justify-center rounded-full bg-[#71A9DB]/25 text-[18px] font-semibold text-[#1860C3]">
                    {{ $initial }}
                </div>
                <p class="mt-2 text-[14px] font-semibold text-navy-900">{{ $user->name }}</p>
                <p class="text-[11.5px] capitalize text-gray-500">{{ $user->role }}</p>
                <div class="mt-2 flex items-center gap-2">
                    <a
                        href="{{ route('profile.edit') }}"
                        class="rounded-full border border-[#E5ECF6] bg-white px-3.5 py-1 text-[11.5px] font-medium text-[#1860C3] transition hover:border-[#71A9DB] hover:bg-[#EEF5FC]"
                    >
                        Edit Profil
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="rounded-full bg-[#1860C3] px-3.5 py-1 text-[11.5px] font-medium text-white transition hover:bg-[#3D80CB]"
                        >
                            Keluar
                        </button>
                    </form>
                </div>
            </div>

            {{-- Mini Kalender --}}
            <div>
                <div class="mb-2 flex items-center justify-between">
                    <h3 class="text-[13.5px] font-semibold text-navy-900">{{ $today->translatedFormat('F Y') }}</h3>
                    <span class="rounded-full bg-[#FFF6E8] px-2.5 py-0.5 text-[11px] font-medium text-[#B86E00]">Hari ini</span>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-medium text-gray-400">
                    <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                </div>
                <div class="mt-1 grid grid-cols-7 gap-0.5 text-center text-[11.5px] tabular-nums">
                    @for ($i = 0; $i < $leadingBlanks; $i++)
                        <span></span>
                    @endfor
                    @for ($day = 1; $day <= $daysInMonth; $day++)
                        @php $isToday = $day === $today->day; @endphp
                        <span class="mx-auto flex h-6 w-6 items-center justify-center rounded-full transition {{ $isToday ? 'bg-[#1860C3] font-semibold text-white' : 'text-gray-700 hover:bg-[#EEF5FC]' }}">
                            {{ $day }}
                        </span>
                    @endfor
                </div>
            </div>

            {{-- Reminders: Antrean penilaian --}}
            <div>
                <div class="mb-2 flex items-center justify-between">
                    <h3 class="text-[13.5px] font-semibold text-navy-900">Perlu Dinilai</h3>
                    <a href="{{ route('admin.hasil.index') }}" class="text-[12px] font-medium text-[#1860C3] hover:underline">Semua</a>
                </div>
                <div class="space-y-2">
                    @forelse ($reminders as $rem)
                        <a
                            href="{{ route('admin.hasil.show', $rem) }}"
                            class="flex items-start gap-2.5 rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] p-2.5 transition hover:border-[#71A9DB] hover:bg-[#EEF5FC]"
                        >
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#FFD6B3] text-[#9A5300]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-medium text-gray-900">{{ $rem->user->name }}</p>
                                <p class="truncate text-[11px] text-gray-500">
                                    {{ $rem->ujian->mataPelajaran->nama }} · {{ $rem->ujian->kelas->nama }}
                                </p>
                            </div>
                        </a>
                    @empty
                        <div class="rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] p-4 text-center text-[12px] text-gray-500">
                            Semua ujian sudah dinilai.
                        </div>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>

    @if (session('status'))
        <div
            x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 3000)"
            x-show="show"
            x-transition.opacity.duration.150ms
            class="fixed bottom-6 right-6 z-50 rounded-xl bg-[#1860C3] px-4 py-2.5 text-[14px] font-medium text-white shadow-sm"
        >
            {{ session('status') }}
        </div>
    @endif
</body>
</html>
