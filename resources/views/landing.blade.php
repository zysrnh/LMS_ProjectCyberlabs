<x-siswa-layout>
    <x-slot:title>{{ __('ui.flexible_learning') }} {{ __('ui.with_csbi') }} CSBI</x-slot:title>
    @push('head')
        <meta name="description" content="{{ __('ui.landing_description') }}">
    @endpush

    @php
        $examsOpen = \App\Models\ExamAccess::isOpen();
        $portal = rtrim(config('services.lms.url'), '/');
        $menu = ['beranda' => __('ui.home'), 'program' => 'Program', 'tentang' => __('ui.about'), 'faq' => 'FAQ'];
        $programs = [
            'A' => ['SD', '1–6', __('ui.program_a_description')],
            'B' => ['SMP', '7–9', __('ui.program_b_description')],
            'C' => ['SMA', '10–12', __('ui.program_c_description')],
        ];
        $questions = [
            __('ui.faq_material_question') => __('ui.faq_material_answer'),
            __('ui.faq_mobile_question') => __('ui.faq_mobile_answer'),
            __('ui.faq_exam_question') => __('ui.faq_exam_answer'),
            __('ui.faq_grade_question') => __('ui.faq_grade_answer'),
        ];
    @endphp

    <div class="landing-brand-intro" aria-hidden="true" id="landing-brand-intro">
        <img data-src="{{ asset('images/brand/animated-primary-light.svg') }}" alt="" width="560" height="600">
    </div>
    <script>
        (() => {
            const intro = document.getElementById('landing-brand-intro');
            const navigation = performance.getEntriesByType('navigation')[0];
            if (!intro || matchMedia('(prefers-reduced-motion: reduce)').matches || navigation?.type === 'back_forward') return;
            const events = ['pointerdown', 'keydown', 'wheel', 'pageshow'];
            let timer;
            const finish = (event) => {
                if (event?.type === 'pageshow' && !event.persisted) return;
                clearTimeout(timer);
                intro.remove();
                events.forEach(name => window.removeEventListener(name, finish));
            };
            intro.querySelector('img').src = intro.querySelector('img').dataset.src;
            intro.classList.add('is-playing');
            events.forEach(name => window.addEventListener(name, finish, { passive: true }));
            timer = setTimeout(finish, 2150);
        })();
    </script>

    <div class="csbi" x-data="{ account: false, active: 'beranda',
        track() {
            const middle = (window.innerHeight + this.$refs.header.offsetHeight) / 2;
            const current = [...this.$refs.pages.children].filter(page => page.getBoundingClientRect().top <= middle).pop();
            this.active = current?.id || 'beranda';
        }
    }" x-init="$nextTick(() => track())" @scroll.window.throttle.60ms="track()" @resize.window.debounce="track()"
        @keydown.escape.window="if (account) { $refs.account.focus(); account = false }">
        <header class="landing-header sticky top-0 z-40" x-ref="header">
            <div class="landing-wrap landing-bar">
                <a href="#beranda" aria-label="{{ __('ui.home') }} CSBI" @click="account = false">
                    <img src="{{ asset('images/brand/horizontal-light.png?v=kit2') }}" alt="CSBI" width="2460" height="840" class="h-10 w-auto object-contain md:h-12">
                </a>
                <nav aria-label="{{ __('ui.main') }}" id="landing-nav" class="landing-nav">
                    @foreach ($menu as $id => $label)
                        <a href="#{{ $id }}" :aria-current="active === '{{ $id }}' ? 'location' : null"
                            @click="account = false">
                            <svg viewBox="0 0 24 24" width="21" height="21" aria-hidden="true">
                                @switch($id)
                                    @case('beranda') <path d="M3 10l9-8 9 8v11h-6v-7H9v7H3z"/> @break
                                    @case('program') <path d="M2 9l10-5 10 5-10 5zM6 11v6q6 5 12 0v-6M22 9v7"/> @break
                                    @case('tentang') <circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-9v.25"/> @break
                                    @case('faq') <path d="M21 12a9 9 0 0 1-13 8l-5 1 1-5a9 9 0 1 1 17-4ZM9.5 9a2.5 2.5 0 1 1 4 2L12 13m0 3v.25"/> @break
                                @endswitch
                            </svg>
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>
                <div class="landing-header-actions flex items-center gap-2">
                    <x-language-switcher/>
                    <div class="relative" @click.outside="account = false" @focusout="if (!$el.contains($event.relatedTarget)) account = false">
                        <button type="button" class="landing-btn primary ui-login-button" x-ref="account"
                            @click="account = !account" :aria-expanded="account" aria-controls="login-options">
                            <x-ui-icon name="action-login"/> {{ __('ui.login') }}
                            <span :class="{ 'rotate-180': account }" class="inline-flex motion-safe:transition-transform"><x-ui-icon name="chevron-down"/></span>
                        </button>
                        <div id="login-options" x-cloak x-show="account" @click="account = false"
                            x-transition:enter="motion-safe:transition motion-safe:duration-200 ease-out"
                            x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                            x-transition:leave="motion-safe:transition motion-safe:duration-150 ease-in"
                            x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
                            class="landing-access absolute top-full mt-2 origin-top-right rounded-2xl border border-gray-200 bg-white p-2 text-sm font-semibold shadow-lg">
                            <a href="{{ route('student.login') }}"><x-admin-icon name="siswa"/>{{ __('ui.student_portal') }}</a>
                            <a href="{{ route('login') }}"><x-admin-icon name="staff"/>{{ __('ui.staff_portal') }}</a>
                            <div class="mt-1 border-t border-slate-100 pt-1">
                                <a href="{{ route('register') }}" class="text-[#1860c3]"><x-admin-icon name="add"/>{{ __('ui.register_student') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        <main x-ref="pages">
            <section id="beranda" class="landing-hero">
                <x-landing-ornaments/>
                <div class="landing-wrap relative grid items-center gap-8 lg:grid-cols-2">
                    <div class="hero-copy">
                        <h1>{{ __('ui.flexible_learning') }}<br>{{ __('ui.with_csbi') }} <span>CSBI<svg aria-hidden="true" viewBox="0 0 160 18" preserveAspectRatio="none"><path fill="#ff9c39" stroke="none" d="M1 13Q59 -7 155 7Q162 9 156 12Q82 5 6 17Q0 18 1 13Z"/></svg></span></h1>
                        <p>{{ __('ui.hero_description') }}</p>
                        <div class="flex flex-wrap justify-center gap-3 lg:justify-start">
                            <a class="landing-btn primary" href="{{ route('student.login') }}">
                                {{ __('ui.start_learning') }} <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
                            </a>
                            @if ($examsOpen)
                            <a class="landing-btn outline-btn" href="{{ route('ujian.identitas') }}">
                                <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="2" width="8" height="4" rx="1.5"/><path d="M8 4H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2m-8 9 3 3 5-6"/></svg>
                                {{ __('ui.take_exam') }}
                            </a>
                            @else
                                <span aria-disabled="true" class="landing-btn outline-btn opacity-70"><x-admin-icon name="lock"/> {{ __('ui.locked_exam') }}</span>
                            @endif
                        </div>
                    </div>
                    <img src="{{ asset('images/belajar.webp') }}" width="1536" height="1024" fetchpriority="high"
                        alt="Dua peserta belajar bersama menggunakan laptop" class="hero-art">
                </div>
                <a href="#program" aria-label="Lihat program kesetaraan" class="landing-next"><x-admin-icon name="down"/></a>
            </section>
            <section id="program">
                <x-landing-ornaments/>
                <div class="landing-wrap landing-section text-center" style="--program-image: url('{{ asset('images/paket.webp') }}')">
                    <h2>{{ __('ui.equivalency_programs') }}</h2>
                    <p class="mt-2 text-base">{{ __('ui.choose_program') }}</p>
                    <div class="program-list mt-8 grid gap-5 md:grid-cols-3">
                        @foreach ($programs as $code => [$level, $classes, $description])
                            <div x-data class="program-{{ $code }}">
                                <button type="button" class="program-card" @click="$refs.details.showModal()" aria-haspopup="dialog">
                                    <span class="relative z-10">
                                        <strong class="block text-[26px] tracking-tight">Paket {{ $code }}</strong>
                                        <span class="block text-base">{{ __('ui.equivalent_to') }} {{ $level }} · {{ __('ui.class') }} {{ $classes }}</span>
                                        <span class="mt-6 flex items-center gap-2 text-sm font-semibold">
                                            {{ __('ui.view_details') }} <svg width="17" height="17" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
                                        </span>
                                    </span>
                                    <span class="program-art" aria-hidden="true"></span>
                                </button>
                                <dialog x-ref="details" aria-labelledby="program-{{ $code }}" class="program-dialog" @click.self="$el.close()">
                                    <div class="p-6 sm:p-8">
                                        <button type="button" aria-label="Tutup" class="absolute right-3 top-3 grid h-11 w-11 place-items-center rounded-full hover:bg-white" @click="$refs.details.close()">
                                            <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path d="m5 5 14 14M5 19 19 5"/></svg>
                                        </button>
                                        <span class="program-art mx-auto block" aria-hidden="true"></span>
                                        <h3 id="program-{{ $code }}" class="mt-3 text-2xl font-bold">Paket {{ $code }} · {{ __('ui.equivalent_to') }} {{ $level }}</h3>
                                        <p class="mt-1 font-semibold">{{ __('ui.class') }} {{ $classes }}</p>
                                        <p class="my-5">{{ $description }}</p>
                                        <a class="landing-btn primary w-full" href="{{ $portal }}/#course">{{ __('ui.explore_materials') }}</a>
                                        @if ($examsOpen)
                                            <a class="landing-btn outline-btn mt-3 w-full" href="{{ route('ujian.identitas', ['paket' => 'Paket '.$code]) }}">{{ __('ui.take_exam') }} Paket {{ $code }}</a>
                                        @endif
                                    </div>
                                </dialog>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
            <section id="tentang" class="bg-[#f3f8ff]">
                <x-landing-ornaments/>
                <div class="landing-wrap landing-section grid items-center gap-7 md:grid-cols-2">
                    <div class="landing-school"><x-school-art/></div>
                    <div class="text-base leading-relaxed">
                        <h2 class="mb-5">{{ __('ui.about_csbi') }}</h2>
                        <p>{{ __('ui.about_intro') }}</p>
                        <p class="mt-3">{{ __('ui.about_lms') }}</p>
                        <a class="landing-btn primary mt-6" href="{{ route('register') }}">
                            {{ __('ui.register_student') }} <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg>
                        </a>
                    </div>
                </div>
            </section>
            <section id="faq">
                <x-landing-ornaments/>
                <div class="landing-wrap landing-section grid gap-7 md:grid-cols-[1fr_2fr]">
                    <h2>{{ __('ui.common_questions') }}</h2>
                    <div x-data="{ openIndex: null }">
                        @foreach ($questions as $question => $answer)
                            <div class="border-b border-gray-200 first:border-t">
                                <button
                                    type="button"
                                    @click="openIndex = openIndex === {{ $loop->index }} ? null : {{ $loop->index }}"
                                    :aria-expanded="(openIndex === {{ $loop->index }}).toString()"
                                    class="group flex w-full cursor-pointer items-center justify-between gap-4 py-5 text-left text-base font-semibold text-navy-900 transition-colors duration-150 hover:text-[#1860c3] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1860c3] motion-safe:active:scale-[.995]"
                                >
                                    <span>{{ $question }}</span>
                                    <svg
                                        width="20"
                                        height="20"
                                        class="shrink-0 motion-safe:transition-transform motion-safe:duration-200 motion-safe:ease-out"
                                        :class="openIndex === {{ $loop->index }} ? 'rotate-180 text-[#1860c3]' : 'text-slate-500 group-hover:text-[#1860c3]'"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    ><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div
                                    class="grid motion-safe:transition-[grid-template-rows,opacity] motion-safe:duration-200 motion-safe:ease-out"
                                    :class="openIndex === {{ $loop->index }} ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                                >
                                    <div class="overflow-hidden">
                                        <p class="pb-5 pr-6 text-slate-600">{{ $answer }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <footer class="border-t border-gray-200 py-6 text-sm">
                    <div class="landing-wrap flex flex-wrap items-center justify-between gap-4">
                        <span>&copy; {{ date('Y') }} PKBM CSBI</span>
                        <a href="#beranda" class="group inline-flex min-h-11 items-center gap-2 font-semibold text-[#1860c3] transition-colors duration-150 hover:text-blue-900 motion-safe:active:scale-95">
                            {{ __('ui.back_to_top') }}
                            <span class="inline-block motion-safe:transition-transform motion-safe:duration-150 motion-safe:group-hover:-translate-y-0.5">↑</span>
                        </a>
                    </div>
                </footer>
            </section>
        </main>
    </div>
</x-siswa-layout>
