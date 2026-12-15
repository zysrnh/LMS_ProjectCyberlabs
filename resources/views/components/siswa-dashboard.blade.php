@props(['siswa', 'title' => 'Dashboard Ujian'])

@php
    $navItems = [
        ['route' => 'ujian.mapel', 'match' => 'ujian.mapel', 'label' => 'Dashboard Ujian'],
        ['route' => 'ujian.nilai', 'match' => 'ujian.nilai', 'label' => 'Nilai'],
    ];
@endphp

<x-siswa-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    <div class="flex min-h-screen flex-col lg:flex-row">
        {{-- Header mobile --}}
        <header class="border-b border-gray-200 bg-white px-4 py-3 lg:hidden">
            <div class="mb-2 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-7 w-auto object-contain">
                    <span class="text-[15px] font-semibold text-navy-900">PKBM CSBI</span>
                </div>
                <form method="POST" action="{{ route('ujian.identitas.ganti') }}">
                    @csrf
                    <button type="submit" class="text-[14px] text-gray-500 hover:text-navy-900">Ganti identitas</button>
                </form>
            </div>
            <nav class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex gap-4">
                    @foreach ($navItems as $item)
                        <a
                            href="{{ route($item['route']) }}"
                            class="text-[14px] font-medium {{ request()->routeIs($item['match']) ? 'text-indigo-600' : 'text-gray-500' }}"
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>
                <span class="truncate text-[13px] tabular-nums text-gray-500">{{ $siswa->name }}</span>
            </nav>
        </header>

        {{-- Sidebar desktop --}}
        <aside class="hidden w-[200px] shrink-0 flex-col justify-between border-r border-gray-200 bg-white p-4 lg:flex">
            <div>
                <div class="mb-6 flex items-center gap-2.5 px-3 pt-2">
                    <img src="{{ asset('images/logo-csbi.png') }}" alt="Logo CSBI" class="h-8 w-auto object-contain">
                    <span class="text-[15px] font-semibold text-navy-900">PKBM CSBI</span>
                </div>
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
                <p class="truncate px-3 text-[13px] font-medium text-gray-900">{{ $siswa->name }}</p>
                <p class="truncate px-3 text-[12px] tabular-nums text-gray-500">{{ $siswa->nis }}</p>
                <p class="mb-3 truncate px-3 text-[12px] text-gray-500">
                    {{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}
                </p>
                <form method="POST" action="{{ route('ujian.identitas.ganti') }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-full rounded px-3 py-2 text-left text-[14px] text-gray-500 transition duration-150 hover:bg-gray-50 hover:text-navy-900 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                    >
                        Ganti identitas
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
</x-siswa-layout>
