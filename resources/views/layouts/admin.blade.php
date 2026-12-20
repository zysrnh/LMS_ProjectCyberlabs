<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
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
        if ($user->isGuru()) {
            unset($sections['Akademik']['paket']);
        }
        if ($user->isAdmin()) {
            $sections['Utama']['staff'] = 'Hak Akses';
        }
        $packages = $user->isGuru() ? $user->paketAjar->sortBy('nama') : \App\Models\Paket::orderBy('id')->get(['id', 'nama']);
    @endphp
    <div class="admin-shell" x-data="{
        compact: localStorage.getItem('lms_sidebar_collapsed') === '1',
        mobile: false,
        expanded: @js(request()->routeIs('admin.ujian.*') ? 'ujian' : (request()->routeIs('admin.hasil.*') ? 'hasil' : '')),
        toggleSidebar() {
            this.compact = !this.compact;
            localStorage.setItem('lms_sidebar_collapsed', this.compact ? '1' : '0');
        },
        togglePackages(key) {
            if (this.compact && window.matchMedia('(min-width: 1024px)').matches) {
                this.toggleSidebar();
                this.expanded = key;
            } else {
                this.expanded = this.expanded === key ? '' : key;
            }
        }
    }" :class="{ 'compact': compact, 'menu-open': mobile }" @keydown.escape.window="mobile = false">
        <button type="button" class="admin-shade" aria-label="Tutup menu" @click="mobile = false"></button>
        <aside class="admin-side" id="admin-menu">
            <div class="side-brand">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logo-csbi.png') }}" alt="CSBI" width="62" height="65">
                </a>
                <button type="button" class="side-toggle hidden rounded-lg p-2 text-slate-500 hover:bg-blue-50 lg:block" @click="toggleSidebar()" :aria-expanded="!compact" :aria-label="compact ? 'Perluas sidebar' : 'Ringkas sidebar'">
                    <x-admin-icon name="panel"/>
                </button>
                <button class="ml-auto p-2 lg:hidden" @click="mobile = false" aria-label="Tutup menu">✕</button>
            </div>
            <nav aria-label="Menu utama">
                @foreach ($sections as $section => $links)
                    <p class="side-heading">{{ $section }}</p>
                    @foreach ($links as $key => $label)
                        @php
                            $route = 'admin.'.$key.($key === 'dashboard' ? '' : '.index');
                            $active = request()->routeIs('admin.'.$key.'*');
                            $expandable = in_array($key, ['ujian', 'hasil']) && $packages->isNotEmpty();
                        @endphp
                        <div>
                            <div @class(['side-link', 'selected' => $active])>
                                @if ($expandable)
                                    <button type="button" title="{{ $label }}" aria-label="{{ $label }}" aria-controls="packages-{{ $key }}"
                                            @click="togglePackages('{{ $key }}')" :aria-expanded="expanded === '{{ $key }}' && (!compact || mobile)">
                                        <x-admin-icon :name="$key"/><span class="side-text">{{ $label }}</span>
                                        <x-admin-icon name="down" class="side-text side-chevron ml-auto mr-3 h-4 w-4"/>
                                    </button>
                                @else
                                    <a href="{{ route($route) }}" title="{{ $label }}" aria-label="{{ $label }}" @if($active) aria-current="page" @endif>
                                        <x-admin-icon :name="$key"/><span class="side-text">{{ $label }}</span>
                                    </a>
                                @endif
                            </div>
                            @if ($expandable)
                                <div id="packages-{{ $key }}" class="side-packages" data-open="{{ $active ? 'yes' : 'no' }}"
                                     :data-open="expanded === '{{ $key }}' ? 'yes' : 'no'">
                                    <div class="min-h-0 overflow-hidden whitespace-nowrap ml-6 border-l border-blue-100 pl-4 text-sm">
                                        <a class="block py-2 hover:text-blue-700 {{ $active && !request()->integer('paket_id') ? 'font-semibold text-blue-700' : 'text-slate-600' }}" href="{{ route($route) }}">Semua paket</a>
                                        @foreach ($packages as $package)
                                            <a class="block py-2 hover:text-blue-700 {{ $active && request()->integer('paket_id') === $package->id ? 'font-semibold text-blue-700' : 'text-slate-600' }}" href="{{ route($route, ['paket_id' => $package->id]) }}">{{ $package->nama }}</a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                @endforeach
            </nav>
            <div class="side-text side-art">
                <svg viewBox="0 0 210 130" fill="none" aria-hidden="true">
                    <circle cx="110" cy="81" r="73" fill="#EFF6FF"/><circle class="school-sun" cx="158" cy="33" r="17" fill="#FFD18A"/>
                    <path class="school-clouds" fill="#DDEEFF" d="M5 51q2-10 12-9c3-16 24-16 28 0q11-2 14 9zm148 8q2-8 11-7c4-14 22-12 24 0q10-2 12 7z"/>
                    <path fill="#A6CBFA" d="M43 71h124v45H43z"/><path fill="#4888DA" d="M37 74l9-13h118l9 13z"/>
                    <path fill="#D8EAFF" d="M74 56l31-22 31 22v60H74z"/><path stroke="#1960BE" stroke-width="6" stroke-linejoin="round" stroke-linecap="round" d="M69 58l36-26 36 26"/>
                    <path stroke="#3776CD" stroke-width="2" d="M105 31V9"/><path fill="#FFAA55" d="M106 9l19 5-19 6z"/>
                    <circle cx="105" cy="60" r="10" fill="white" stroke="#74ABEC" stroke-width="3"/><path stroke="#2869BF" stroke-width="2" d="M105 54v6l4 2"/>
                    <path fill="#387BCC" d="M92 116V91a13 13 0 0 1 26 0v25z"/><path stroke="#FFF" stroke-width="7" stroke-dasharray="8 7" d="M51 81v26m13-26v26m82-26v26m13-26v26"/>
                    <path fill="#86CFC5" d="M27 106c-22 0-10-49 0-49s23 49 0 49m153 0c-20 0-9-39 0-39s21 39 0 39"/>
                    <path stroke="#389C98" stroke-width="3" d="M27 116V80m153 36V86"/>
                    <path fill="#B7D8FF" d="M2 117q102-5 206 0-100 12-206 0"/>
                </svg>
            </div>
            <div class="mt-auto">
                <div class="side-link"><a href="{{ route('profile.edit') }}" title="Profil saya" aria-label="Profil saya"><x-admin-icon name="guru"/><span class="side-text">Profil saya</span></a></div>
                <form class="side-link" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="text-red-600" title="Keluar" aria-label="Keluar"><x-admin-icon name="exit"/><span class="side-text">Keluar</span></button>
                </form>
            </div>
        </aside>
        <main class="relative isolate min-w-0 flex-1">
            <div class="admin-decor" aria-hidden="true">
                <i></i><i></i><i></i>
                <svg class="flight" viewBox="0 0 430 94" fill="none">
                    <path d="M5 75C72 90 141 10 188 43S164 93 169 57C177 12 240 87 330 42" stroke="#92b8ed" stroke-width="2" stroke-dasharray="5 7" stroke-linecap="round"/>
                    <g class="plane">
                        <path d="M330 36L394 12L369 68L353 47Z" fill="#c5ddff" stroke="#7daff1" stroke-width="2" stroke-linejoin="round"/>
                        <path d="M353 47L394 12L351 58Z" fill="#89b9f7" stroke="#7daff1" stroke-linejoin="round"/>
                    </g>
                    <path class="spark" d="M98 12q1 11 12 12-11 1-12 12-1-11-12-12 11-1 12-12M280 54q1 14 14 15-13 1-14 15-1-14-14-15 13-1 14-15" fill="#ffc373"/>
                    <circle cx="246" cy="26" r="5" fill="#8bdad2"/>
                    <circle cx="406" cy="63" r="4" fill="#98bff3"/>
                </svg>
            </div>
            <header class="flex h-16 items-center gap-3 border-b border-slate-200 bg-white px-4 sm:px-8 lg:h-[72px]">
                <a class="lg:hidden" href="{{ route('admin.dashboard') }}"><img class="w-9" src="{{ asset('images/logo-csbi.png') }}" alt="CSBI"></a>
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
            <div class="mx-auto flex max-w-[1600px] flex-col p-4 sm:p-6 xl:p-8">
                @if ($user->isGuru() && $packages->isEmpty())
                    <p class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Belum ada paket mengajar. Hubungi admin untuk mendapat penugasan.</p>
                @elseif ($user->isPengawas())
                    <p class="mb-4 text-sm font-medium text-blue-800">Mode pengawas · Akses hanya untuk melihat data</p>
                @endif
                {{ $slot }}
            </div>
            <nav class="mobile-toolbar" aria-label="Navigasi cepat">
                @foreach (['dashboard' => 'Beranda', 'siswa' => 'Siswa', 'ujian' => 'Ujian', 'hasil' => 'Hasil'] as $key => $label)
                    <a href="{{ route('admin.'.$key.($key === 'dashboard' ? '' : '.index')) }}"
                       @if(request()->routeIs('admin.'.$key.'*')) aria-current="page" @endif>
                        <span><x-admin-icon :name="$key"/></span>{{ $label }}
                    </a>
                @endforeach
                <button type="button" @click="mobile = true" aria-controls="admin-menu" :aria-expanded="mobile"
                        @class(['active' => request()->routeIs('admin.paket.*', 'admin.staff.*')])>
                    <span><x-admin-icon name="menu"/></span>Menu
                </button>
            </nav>
        </main>
    </div>
    @if (session('status'))
        <div
            x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 3000)"
            x-show="show"
            x-transition.opacity.duration.150ms
            class="fixed bottom-[calc(5rem+env(safe-area-inset-bottom))] right-6 z-50 rounded-xl bg-[#1860C3] px-4 py-2.5 text-[14px] font-medium text-white shadow-sm lg:bottom-6"
        >
            {{ session('status') }}
        </div>
    @endif
</body>
</html>
