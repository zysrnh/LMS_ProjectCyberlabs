<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Admin' }} — {{ config('app.name', 'LMS CSBI') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/symbol.svg?v=kit2') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F7F9FC] font-sans text-[15px] leading-[1.6] text-gray-900 antialiased">
    @php
        $user = auth()->user();
        $sections = [
            __('ui.main') => ['dashboard' => __('ui.dashboard'), 'siswa' => __('ui.students'), 'leaderboard' => __('ui.leaderboard')],
            __('ui.academic') => ['paket' => __('ui.packages_classes'), 'materi' => __('ui.materials'), 'absensi' => __('ui.attendance'), 'jadwal' => __('ui.schedule_calendar'), 'ujian' => __('ui.exams_questions'), 'hasil' => __('ui.exam_results')],
        ];
        if ($user->isGuru()) {
            unset($sections[__('ui.academic')]['paket']);
        }
        if ($user->isAdmin()) {
            $sections[__('ui.main')]['staff'] = __('ui.access');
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
                    <img class="brand-full" src="{{ asset('images/brand/primary-light.png?v=kit2') }}" alt="CSBI" width="62" height="65">
                    <img class="brand-symbol" src="{{ asset('images/brand/symbol.svg?v=kit2') }}" alt="CSBI" width="42" height="42">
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
                                        <a class="block py-2 hover:text-blue-700 {{ $active && !request()->integer('paket_id') ? 'font-semibold text-blue-700' : 'text-slate-600' }}" href="{{ route($route) }}">{{ __('ui.all_packages') }}</a>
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
            <div class="side-text side-art mt-4">
                <x-school-art/>
            </div>
            <div class="mt-auto">
                <div class="side-link"><a href="{{ route('profile.edit') }}" title="{{ __('ui.my_profile') }}" aria-label="{{ __('ui.my_profile') }}"><x-admin-icon name="guru"/><span class="side-text">{{ __('ui.my_profile') }}</span></a></div>
                <form class="side-link" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="text-red-600" title="{{ __('ui.logout') }}" aria-label="{{ __('ui.logout') }}"><x-admin-icon name="exit"/><span class="side-text">{{ __('ui.logout') }}</span></button>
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
                <a class="lg:hidden" href="{{ route('admin.dashboard') }}"><img class="h-9 w-9 object-contain" src="{{ asset('images/brand/symbol.svg?v=kit2') }}" alt="CSBI"></a>
                <span class="truncate text-base font-semibold">{{ $title }}</span>
                <div class="ml-auto hidden items-center gap-2 border-r border-slate-200 pr-5 text-[13px] text-slate-600 sm:flex">
                    <x-admin-icon name="calendar" class="h-[17px] w-[17px]"/>
                    {{ now('Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('l, j F Y') }}
                </div>
                <x-language-switcher/>
                <a href="{{ route('profile.edit') }}" class="ml-auto flex items-center gap-2.5 sm:ml-2" aria-label="Profil {{ $user->name }}">
                    <span class="grid h-10 w-10 place-items-center rounded-full bg-blue-100 font-semibold text-blue-800">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <span class="hidden max-w-[180px] truncate text-sm font-semibold sm:block">{{ $user->name }}<small class="block font-normal text-slate-500">{{ ucfirst($user->role) }}</small></span>
                </a>
            </header>
            <div class="mx-auto flex max-w-[1600px] flex-col p-4 sm:p-6 xl:p-8">
                @if ($user->isGuru() && $packages->isEmpty())
                    <p class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">{{ __('ui.no_teaching_package') }}</p>
                @elseif ($user->isPengawas())
                    <p class="mb-4 text-sm font-medium text-blue-800">{{ __('ui.observer_mode') }}</p>
                @endif
                {{ $slot }}
            </div>
            <nav class="mobile-toolbar" aria-label="Navigasi cepat">
                @foreach (['dashboard' => __('ui.home'), 'siswa' => __('ui.student'), 'ujian' => __('ui.exams'), 'hasil' => __('ui.grades')] as $key => $label)
                    <a href="{{ route('admin.'.$key.($key === 'dashboard' ? '' : '.index')) }}"
                       @if(request()->routeIs('admin.'.$key.'*')) aria-current="page" @endif>
                        <span><x-admin-icon :name="$key"/></span>{{ $label }}
                    </a>
                @endforeach
                <button type="button" @click="mobile = true" aria-controls="admin-menu" :aria-expanded="mobile"
                        @class(['active' => request()->routeIs('admin.paket.*', 'admin.staff.*', 'admin.materi.*')])>
                    <span><x-admin-icon name="menu"/></span>Menu
                </button>
            </nav>
        </main>
    </div>
    <x-toast :message="session('status')" :type="session('status') === 'Ujian masih berlangsung' ? 'info' : 'success'"/>
</body>
</html>
