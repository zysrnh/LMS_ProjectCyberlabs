@props(['siswa', 'title' => 'Dashboard Ujian'])

@php
    $navItems = [
        ['route' => 'ujian.mapel', 'match' => 'ujian.mapel', 'label' => 'Dashboard Ujian', 'icon' => 'dashboard'],
        ['route' => 'ujian.nilai', 'match' => 'ujian.nilai', 'label' => 'Nilai', 'icon' => 'nilai'],
    ];

    $today = now()->locale('id');
    $monthStart = $today->copy()->startOfMonth();
    $daysInMonth = $today->daysInMonth;
    $leadingBlanks = $monthStart->dayOfWeekIso - 1;
    $initial = strtoupper(mb_substr($siswa->name, 0, 1));

    $doneUjianIds = \App\Models\Attempt::where('user_id', $siswa->id)
        ->whereIn('status', ['selesai', 'menunggu_penilaian'])
        ->pluck('ujian_id');

    $upcomingExams = \App\Models\Ujian::with('mataPelajaran')
        ->where('kelas_id', $siswa->kelas_id)
        ->where('is_active', true)
        ->whereNotIn('id', $doneUjianIds)
        ->orderBy('urutan')
        ->orderBy('id')
        ->take(3)
        ->get();
@endphp

<x-siswa-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    <div
        x-data="{
            sidebarCollapsed: localStorage.getItem('lms_sidebar_collapsed') === '1',
            mx: 0,
            my: 0,
            toggleSidebar() {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                localStorage.setItem('lms_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
            }
        }"
        @mousemove.window="mx = ($event.clientX / window.innerWidth - 0.5) * 20; my = ($event.clientY / window.innerHeight - 0.5) * 20"
        class="flex min-h-screen flex-col bg-[#F7F9FC] lg:h-screen lg:flex-row lg:overflow-hidden"
    >
        {{-- Header mobile --}}
        <header class="border-b border-[#E5ECF6] bg-white px-4 py-3 lg:hidden">
            <div class="mb-3 flex items-center justify-between">
                <div class="inline-flex items-center">
                    <img src="{{ asset('images/logo-csbi.png') }}" alt="CSBI" class="h-9 w-auto object-contain">
                </div>
                <form method="POST" action="{{ route('ujian.identitas.ganti') }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-[#F7F9FC] px-3 py-1.5 text-[13px] font-medium text-gray-600 hover:bg-red-50 hover:text-red-600">
                        {{ session('student_pin_id') ? 'Keluar' : 'Ganti identitas' }}
                    </button>
                </form>
            </div>
            <nav class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex gap-2">
                    @foreach ($navItems as $item)
                        <a
                            href="{{ route($item['route']) }}"
                            class="rounded-lg px-2.5 py-1 text-[13px] font-medium transition {{ request()->routeIs($item['match']) ? 'bg-[#EEF5FC] text-[#1860C3]' : 'text-gray-600 hover:bg-[#F7F9FC] hover:text-[#1860C3]' }}"
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>
                <span class="truncate text-[12px] text-gray-500">{{ $siswa->name }}</span>
            </nav>
        </header>

        {{-- Sidebar desktop putih bersih (collapsible + animasi smooth) --}}
        <aside
            :class="sidebarCollapsed ? 'w-[78px] px-3' : 'w-[228px] px-4'"
            class="relative hidden shrink-0 flex-col justify-between overflow-hidden border-r border-[#E5ECF6] bg-white py-5 text-gray-700 transition-all duration-300 ease-in-out lg:flex"
        >
            {{-- Ornamen halus background sidebar --}}
            <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
                <div class="absolute -left-10 -top-10 h-32 w-32 rounded-full bg-[#EEF5FC]/80"></div>
                <div class="absolute -right-8 top-1/3 h-20 w-20 rounded-full border border-[#71A9DB]/20 bg-[#F7F9FC]/60"></div>
                <div class="absolute left-6 bottom-28 h-2.5 w-2.5 rounded-full bg-[#FFBF6B]/35"></div>
                <div class="absolute -bottom-10 -right-10 h-36 w-36 rounded-full bg-[#EEF5FC]/70"></div>
                <div class="absolute bottom-16 left-10 h-14 w-14 rounded-2xl border border-[#E5ECF6]/80 rotate-12"></div>
            </div>

            <div class="relative z-10">
                <div
                    :class="sidebarCollapsed ? 'flex-col gap-3' : 'relative justify-center'"
                    class="mb-7 flex items-center px-1"
                >
                    <div class="flex items-center justify-center">
                        <img
                            src="{{ asset('images/logo-csbi.png') }}"
                            alt="CSBI"
                            :class="sidebarCollapsed ? 'h-9' : 'h-12'"
                            class="w-auto object-contain transition-all duration-300"
                        >
                    </div>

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
                            @else
                                <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/>
                                </svg>
                            @endif

                            <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="truncate whitespace-nowrap">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="space-y-3">
                <div
                    x-show="!sidebarCollapsed"
                    x-transition.opacity.duration.150ms
                    class="rounded-xl border border-[#FFBF6B]/40 bg-[#FFF6E8] p-3"
                >
                    <p class="text-[11px] font-semibold text-[#9A5300]">Aturan Ujian</p>
                    <p class="mt-0.5 text-[11px] leading-relaxed text-[#B86E00]">
                        Maks. 3x pindah tab sebelum otomatis terkirim.
                    </p>
                </div>

                <div class="border-t border-[#E5ECF6] pt-3">
                    <form method="POST" action="{{ route('ujian.identitas.ganti') }}">
                        @csrf
                        <button
                            type="submit"
                            title="{{ session('student_pin_id') ? 'Keluar' : 'Ganti identitas' }}"
                            :class="sidebarCollapsed ? 'justify-center px-0' : 'px-3.5'"
                            class="flex w-full items-center gap-2.5 rounded-xl py-2.5 text-left text-[14px] font-medium text-gray-500 transition duration-150 hover:bg-red-50 hover:text-red-600 focus:outline-none"
                        >
                            <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                            </svg>
                            <span x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="whitespace-nowrap">{{ session('student_pin_id') ? 'Keluar' : 'Ganti identitas' }}</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main content + ornamen terbang pastel --}}
        <main class="relative min-w-0 flex-1 overflow-x-hidden p-4 sm:p-6 lg:flex lg:h-full lg:flex-col lg:overflow-y-auto lg:p-6">
            {{-- Ornamen background terbang --}}
            <div class="pointer-events-none absolute inset-0 overflow-hidden z-0" aria-hidden="true">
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
                <div class="mb-4 flex shrink-0 items-center justify-between">
                    <div class="text-[13px] font-medium text-gray-500">
                        {{ $today->translatedFormat('l, d F Y') }}
                    </div>
                    <div class="flex items-center gap-2 xl:hidden">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[#EEF5FC] text-[13px] font-semibold text-[#1860C3]">
                            {{ $initial }}
                        </span>
                        <span class="text-[13px] font-medium text-gray-800">{{ $siswa->name }}</span>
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
                <p class="mt-2 text-[14px] font-semibold text-navy-900">{{ $siswa->name }}</p>
                <p class="text-[11.5px] text-gray-500">
                    {{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}
                </p>
                <form method="POST" action="{{ route('ujian.identitas.ganti') }}" class="mt-2">
                    @csrf
                    <button
                        type="submit"
                        class="rounded-full bg-[#1860C3] px-4 py-1 text-[11.5px] font-medium text-white transition hover:bg-[#3D80CB]"
                    >
                        {{ session('student_pin_id') ? 'Keluar' : 'Ganti identitas' }}
                    </button>
                </form>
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

            {{-- Reminders: Belum dikerjakan --}}
            <div>
                <div class="mb-2 flex items-center justify-between">
                    <h3 class="text-[13.5px] font-semibold text-navy-900">Belum Dikerjakan</h3>
                    <span class="text-[12px] font-medium text-[#1860C3]">{{ $upcomingExams->count() }} mapel</span>
                </div>
                <div class="relative z-10 space-y-2">
                    @forelse ($upcomingExams as $exam)
                        <div class="flex items-start gap-2.5 rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] p-2.5">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#FFD6B3] text-[#9A5300]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-medium text-gray-900">{{ $exam->mataPelajaran->nama }}</p>
                                <p class="text-[11px] tabular-nums text-gray-500">{{ $exam->durasi_menit }} menit</p>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-xl border border-[#E5ECF6] bg-[#EEF5FC] p-4 text-center text-[12px] font-medium text-[#1860C3]">
                            Semua ujian sudah selesai dikerjakan!
                        </div>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
</x-siswa-layout>
