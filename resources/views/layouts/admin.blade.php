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
        $sections = [
            'Utama' => ['dashboard' => 'Dashboard', 'siswa' => 'Daftar Siswa'],
            'Akademik' => ['paket' => 'Paket & Kelas', 'ujian' => 'Ujian & Soal', 'hasil' => 'Hasil Ujian'],
        ];
        if (!$user->isAdmin()) {
            unset($sections['Akademik']['paket']);
        }
        $packages = \App\Models\Paket::orderBy('id')->get(['id', 'nama']);
    @endphp
    <div class="admin-shell" x-data="{
        compact: localStorage.getItem('lms_sidebar_collapsed') === '1',
        mobile: false,
        toggle() {
            this.compact = !this.compact;
            localStorage.setItem('lms_sidebar_collapsed', this.compact ? '1' : '0');
        }
    }" :class="{ 'compact': compact, 'menu-open': mobile }" @keydown.escape.window="mobile = false">
        <button type="button" class="admin-shade" aria-label="Tutup menu" @click="mobile = false"></button>
        <aside class="admin-side" id="admin-menu">
            <div class="flex items-center gap-2.5 px-1">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <img class="w-10" src="{{ asset('images/logo-csbi.png') }}" alt="CSBI">
                    <span class="side-text text-lg font-bold tracking-tight">LMS CSBI</span>
                </a>
                <button class="ml-auto hidden rounded-lg p-1 text-slate-500 hover:bg-blue-50 lg:block" @click="toggle()" :aria-label="compact ? 'Perluas sidebar' : 'Ringkas sidebar'">
                    <x-admin-icon name="panel"/>
                </button>
                <button class="ml-auto p-2 lg:hidden" @click="mobile = false" aria-label="Tutup menu">✕</button>
            </div>
            <nav class="mb-8" aria-label="Menu utama">
                @foreach ($sections as $section => $links)
                    <p class="side-heading">{{ $section }}</p>
                    @foreach ($links as $key => $label)
                        @php
                            $route = 'admin.'.$key.($key === 'dashboard' ? '' : '.index');
                            $active = request()->routeIs('admin.'.$key.'*');
                            $expandable = in_array($key, ['ujian', 'hasil']) && $packages->isNotEmpty();
                        @endphp
                        <div x-data="{ open: @js($active) }">
                            <div @class(['side-link', 'selected' => $active])>
                                <a href="{{ route($route) }}" title="{{ $label }}" aria-label="{{ $label }}" @if($active) aria-current="page" @endif>
                                    <x-admin-icon :name="$key"/><span class="side-text">{{ $label }}</span>
                                </a>
                                @if ($expandable)
                                    <button class="side-text p-3" @click="open = !open" :aria-expanded="open" aria-label="Pilihan paket {{ $label }}">
                                        <x-admin-icon name="down" class="h-4 w-4" ::class="{ 'rotate-180': open }"/>
                                    </button>
                                @endif
                            </div>
                            @if ($expandable)
                                <div class="side-text ml-6 border-l border-blue-100 pl-4 text-sm" x-cloak x-show="open">
                                    @foreach ($packages as $package)
                                        <a class="block py-2 hover:text-blue-700 {{ $active && request()->integer('paket_id') === $package->id ? 'font-semibold text-blue-700' : 'text-slate-600' }}" href="{{ route($route, ['paket_id' => $package->id]) }}">{{ $package->nama }}</a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                @endforeach
            </nav>
            <div class="mt-auto">
                <svg viewBox="0 0 210 130" class="side-text mb-5 w-full" fill="none" aria-hidden="true">
                    <circle cx="110" cy="81" r="73" fill="#EFF6FF"/><circle cx="158" cy="33" r="17" fill="#FFD18A"/>
                    <path fill="#DDEEFF" d="M5 51q2-10 12-9c3-16 24-16 28 0q11-2 14 9zm148 8q2-8 11-7c4-14 22-12 24 0q10-2 12 7z"/>
                    <path fill="#A6CBFA" d="M43 71h124v45H43z"/><path fill="#4888DA" d="M37 74l9-13h118l9 13z"/>
                    <path fill="#D8EAFF" d="M74 56l31-22 31 22v60H74z"/><path stroke="#1960BE" stroke-width="6" stroke-linejoin="round" stroke-linecap="round" d="M69 58l36-26 36 26"/>
                    <path stroke="#3776CD" stroke-width="2" d="M105 31V9"/><path fill="#FFAA55" d="M106 9l19 5-19 6z"/>
                    <circle cx="105" cy="60" r="10" fill="white" stroke="#74ABEC" stroke-width="3"/><path stroke="#2869BF" stroke-width="2" d="M105 54v6l4 2"/>
                    <path fill="#387BCC" d="M92 116V91a13 13 0 0 1 26 0v25z"/><path stroke="#FFF" stroke-width="7" stroke-dasharray="8 7" d="M51 81v26m13-26v26m82-26v26m13-26v26"/>
                    <path fill="#86CFC5" d="M27 106c-22 0-10-49 0-49s23 49 0 49m153 0c-20 0-9-39 0-39s21 39 0 39"/>
                    <path stroke="#389C98" stroke-width="3" d="M27 116V80m153 36V86"/>
                    <path fill="#B7D8FF" d="M2 117q102-5 206 0-100 12-206 0"/>
                </svg>
                <div class="side-link"><a href="{{ route('profile.edit') }}" title="Profil saya" aria-label="Profil saya"><x-admin-icon name="guru"/><span class="side-text">Profil saya</span></a></div>
                <form class="side-link" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="text-red-600" title="Keluar" aria-label="Keluar"><x-admin-icon name="exit"/><span class="side-text">Keluar</span></button>
                </form>
            </div>
        </aside>
        <main class="min-w-0 flex-1">
            <header class="flex h-[72px] items-center gap-3 border-b border-slate-200 bg-white px-4 sm:px-8">
                <button class="p-1 lg:hidden" @click="mobile = true" aria-controls="admin-menu" :aria-expanded="mobile" aria-label="Buka menu"><x-admin-icon name="menu"/></button>
                <span class="truncate text-base font-semibold">{{ $title }}</span>
                <div class="ml-auto hidden items-center gap-2 border-r border-slate-200 pr-5 text-[13px] text-slate-600 sm:flex">
                    <x-admin-icon name="calendar" class="h-[17px] w-[17px]"/>
                    {{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y') }}
                </div>
                <a href="{{ route('profile.edit') }}" class="ml-auto flex items-center gap-2.5 sm:ml-2" aria-label="Profil {{ $user->name }}">
                    <span class="grid h-10 w-10 place-items-center rounded-full bg-blue-100 font-semibold text-blue-800">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <span class="hidden max-w-[180px] truncate text-sm font-semibold sm:block">{{ $user->name }}<small class="block font-normal text-slate-500">{{ ucfirst($user->role) }}</small></span>
                </a>
            </header>
            <div class="mx-auto flex max-w-[1600px] flex-col p-4 sm:p-6 xl:p-8">{{ $slot }}</div>
        </main>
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
