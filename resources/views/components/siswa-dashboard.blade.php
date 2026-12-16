@props(['siswa', 'title' => 'Dashboard Ujian'])

@php
    $navItems = [
        ['route' => 'ujian.mapel', 'match' => 'ujian.mapel', 'label' => 'Dashboard Ujian', 'icon' => 'dashboard'],
        ['route' => 'ujian.nilai', 'match' => 'ujian.nilai', 'label' => 'Nilai', 'icon' => 'nilai'],
    ];

    $today = now();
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
        ->take(4)
        ->get();
@endphp

<x-siswa-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    <div class="flex min-h-screen flex-col bg-[#F7F9FC] lg:flex-row">
        {{-- Header mobile --}}
        <header class="bg-[#1860C3] px-4 py-3 text-white lg:hidden">
            <div class="mb-3 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white p-1">
                        <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-full w-auto object-contain">
                    </span>
                    <span class="text-[15px] font-semibold text-white">PKBM CSBI</span>
                </div>
                <form method="POST" action="{{ route('ujian.identitas.ganti') }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-white/15 px-3 py-1 text-[13px] font-medium text-white hover:bg-white/25">
                        Ganti identitas
                    </button>
                </form>
            </div>
            <nav class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex gap-2">
                    @foreach ($navItems as $item)
                        <a
                            href="{{ route($item['route']) }}"
                            class="rounded-lg px-2.5 py-1 text-[13px] font-medium transition {{ request()->routeIs($item['match']) ? 'bg-white text-[#1860C3]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>
                <span class="truncate text-[12px] text-white/85">{{ $siswa->name }}</span>
            </nav>
        </header>

        {{-- Sidebar desktop --}}
        <aside class="hidden w-[224px] shrink-0 flex-col justify-between bg-[#1860C3] p-4 text-white lg:flex">
            <div>
                <div class="mb-7 flex items-center gap-3 px-2 pt-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white p-1">
                        <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-full w-auto object-contain">
                    </span>
                    <div>
                        <span class="block text-[15px] font-semibold leading-tight text-white">PKBM CSBI</span>
                        <span class="block text-[11px] text-white/70">Portal Ujian Siswa</span>
                    </div>
                </div>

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
                            @else
                                <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/>
                                </svg>
                            @endif

                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="space-y-3">
                <div class="rounded-xl bg-white/10 p-3.5">
                    <p class="text-[12px] font-semibold text-[#FFBF6B]">Aturan Ujian</p>
                    <p class="mt-0.5 text-[12px] leading-relaxed text-white/80">
                        Jangan pindah tab selama ujian berlangsung (maks. 3x otomatis terkirim).
                    </p>
                </div>

                <form method="POST" action="{{ route('ujian.identitas.ganti') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-left text-[14px] font-medium text-white/80 transition duration-150 hover:bg-white/10 hover:text-white focus:outline-none"
                    >
                        <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                        </svg>
                        <span>Ganti identitas</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main content --}}
        <main class="min-w-0 flex-1 p-4 sm:p-6 lg:p-8">
            <div class="mx-auto w-full max-w-5xl">
                <div class="mb-5 flex items-center justify-between">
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
            </div>
        </main>

        {{-- Right panel --}}
        <aside class="hidden w-[290px] shrink-0 flex-col gap-6 border-l border-[#E5ECF6] bg-white p-6 xl:flex">
            {{-- Profile --}}
            <div class="flex flex-col items-center rounded-2xl bg-[#F7F9FC] p-5 text-center">
                <div class="flex h-16 w-16 items-center justify-center rounded-full bg-[#71A9DB]/25 text-[22px] font-semibold text-[#1860C3]">
                    {{ $initial }}
                </div>
                <p class="mt-3 text-[15px] font-semibold text-navy-900">{{ $siswa->name }}</p>
                <p class="text-[12px] text-gray-500">
                    {{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}
                </p>
                <form method="POST" action="{{ route('ujian.identitas.ganti') }}" class="mt-3">
                    @csrf
                    <button
                        type="submit"
                        class="rounded-full bg-[#1860C3] px-4 py-1.5 text-[12px] font-medium text-white transition hover:bg-[#3D80CB]"
                    >
                        Ganti identitas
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

            {{-- Reminders: Belum dikerjakan --}}
            <div>
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-[14px] font-semibold text-navy-900">Belum Dikerjakan</h3>
                    <span class="text-[12px] font-medium text-[#1860C3]">{{ $upcomingExams->count() }} mapel</span>
                </div>
                <div class="space-y-2.5">
                    @forelse ($upcomingExams as $exam)
                        <div class="flex items-start gap-3 rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] p-3">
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
