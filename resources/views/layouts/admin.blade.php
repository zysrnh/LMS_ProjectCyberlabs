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
            ['route' => 'admin.siswa.index', 'match' => 'admin.siswa.*', 'label' => 'Siswa', 'icon' => 'siswa', 'roles' => ['admin']],
        ];
        $navItems = array_filter($navItems, fn ($item) => in_array($user->role, $item['roles'], true));

        $today = now();
        $monthStart = $today->copy()->startOfMonth();
        $daysInMonth = $today->daysInMonth;
        $leadingBlanks = $monthStart->dayOfWeekIso - 1;
        $reminders = \App\Models\Attempt::with(['user', 'ujian.mataPelajaran', 'ujian.kelas'])
            ->where('status', 'menunggu_penilaian')
            ->latest('finished_at')
            ->take(4)
            ->get();
        $initial = strtoupper(mb_substr($user->name, 0, 1));
    @endphp

    <div class="flex min-h-screen flex-col lg:flex-row">
        {{-- Header mobile --}}
        <header class="bg-[#1860C3] px-4 py-3 text-white lg:hidden">
            <div class="mb-3 flex items-center justify-between">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white p-1">
                        <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-full w-auto object-contain">
                    </span>
                    <span class="text-[15px] font-semibold text-white">LMS CSBI</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-white/15 px-3 py-1 text-[13px] font-medium text-white hover:bg-white/25">
                        Keluar
                    </button>
                </form>
            </div>
            <nav class="flex flex-wrap gap-2">
                @foreach ($navItems as $item)
                    <a
                        href="{{ route($item['route']) }}"
                        class="rounded-lg px-2.5 py-1 text-[13px] font-medium transition {{ request()->routeIs($item['match']) ? 'bg-white text-[#1860C3]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </header>

        {{-- Sidebar desktop --}}
        <aside class="hidden w-[224px] shrink-0 flex-col justify-between bg-[#1860C3] p-4 text-white lg:flex">
            <div>
                <a href="{{ route('admin.dashboard') }}" class="mb-7 flex items-center gap-3 px-2 pt-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white p-1">
                        <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-full w-auto object-contain">
                    </span>
                    <div>
                        <span class="block text-[15px] font-semibold leading-tight text-white">LMS CSBI</span>
                        <span class="block text-[11px] text-white/70">Panel {{ ucfirst($user->role) }}</span>
                    </div>
                </a>

                <nav class="space-y-1.5">
                    @foreach ($navItems as $item)
                        @php $isActive = request()->routeIs($item['match']); @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            class="relative flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-[14px] transition duration-150 {{ $isActive ? 'bg-white/15 font-semibold text-white' : 'font-medium text-white/75 hover:bg-white/10 hover:text-white' }}"
                        >
                            @if ($isActive)
                                <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#FFBF6B]"></span>
                            @endif

                            @if ($item['icon'] === 'dashboard')
                                <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>
                                </svg>
                            @elseif ($item['icon'] === 'hasil')
                                <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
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

                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="space-y-3">
                <div class="rounded-xl bg-white/10 p-3.5">
                    <p class="text-[12px] font-semibold text-[#FFBF6B]">PKBM CSBI</p>
                    <p class="mt-0.5 text-[12px] leading-relaxed text-white/80">
                        Sistem Penilaian Akhir Semester terpadu.
                    </p>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-left text-[14px] font-medium text-white/80 transition duration-150 hover:bg-white/10 hover:text-white focus:outline-none"
                    >
                        <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main content --}}
        <main class="min-w-0 flex-1 p-4 sm:p-6 lg:p-8">
            <div class="mx-auto w-full max-w-5xl">
                {{-- Top bar tanggal --}}
                <div class="mb-5 flex items-center justify-between">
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
            </div>
        </main>

        {{-- Right panel --}}
        <aside class="hidden w-[290px] shrink-0 flex-col gap-6 border-l border-[#E5ECF6] bg-white p-6 xl:flex">
            {{-- Profile --}}
            <div class="flex flex-col items-center rounded-2xl bg-[#F7F9FC] p-5 text-center">
                <div class="flex h-16 w-16 items-center justify-center rounded-full bg-[#71A9DB]/25 text-[22px] font-semibold text-[#1860C3]">
                    {{ $initial }}
                </div>
                <p class="mt-3 text-[15px] font-semibold text-navy-900">{{ $user->name }}</p>
                <p class="text-[12px] capitalize text-gray-500">{{ $user->role }}</p>
                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button
                        type="submit"
                        class="rounded-full bg-[#1860C3] px-4 py-1.5 text-[12px] font-medium text-white transition hover:bg-[#3D80CB]"
                    >
                        Keluar
                    </button>
                </form>
            </div>

            {{-- Mini Kalender --}}
            <div>
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-[14px] font-semibold text-navy-900">{{ $today->translatedFormat('F Y') }}</h3>
                    <span class="rounded-full bg-[#FFF6E8] px-2.5 py-0.5 text-[11px] font-medium text-[#B86E00]">Hari ini</span>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-medium text-gray-400">
                    <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                </div>
                <div class="mt-1.5 grid grid-cols-7 gap-1 text-center text-[12px] tabular-nums">
                    @for ($i = 0; $i < $leadingBlanks; $i++)
                        <span></span>
                    @endfor
                    @for ($day = 1; $day <= $daysInMonth; $day++)
                        @php $isToday = $day === $today->day; @endphp
                        <span class="flex h-7 w-7 mx-auto items-center justify-center rounded-full {{ $isToday ? 'bg-[#1860C3] font-semibold text-white' : 'text-gray-700 hover:bg-[#EEF5FC]' }}">
                            {{ $day }}
                        </span>
                    @endfor
                </div>
            </div>

            {{-- Reminders: Antrean penilaian --}}
            <div>
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-[14px] font-semibold text-navy-900">Perlu Dinilai</h3>
                    <a href="{{ route('admin.hasil.index') }}" class="text-[12px] font-medium text-[#1860C3] hover:underline">Semua</a>
                </div>
                <div class="space-y-2.5">
                    @forelse ($reminders as $rem)
                        <a
                            href="{{ route('admin.hasil.show', $rem) }}"
                            class="flex items-start gap-3 rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] p-3 transition hover:border-[#71A9DB] hover:bg-[#EEF5FC]"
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
