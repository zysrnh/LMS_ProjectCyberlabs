<x-admin-layout>
    <x-slot:title>{{ __('ui.leaderboard') }}</x-slot:title>

    @php
        $summaryCards = [
            ['siswa', __('ui.total_students'), number_format($summary['total_students'], 0, ',', '.'), '#1860c3', '#eaf3ff'],
            ['leaderboard', __('ui.total_points'), number_format($summary['total_points'], 0, ',', '.'), '#0a918b', '#def8f3'],
            ['hasil', __('ui.avg_points_per_student'), number_format($summary['avg_points'], 1, ',', '.'), '#8159cb', '#f1ebff'],
            ['flame', __('ui.highest_active_streak'), $summary['highest_streak'].' '.__('ui.days'), '#c66a0a', '#fff2df'],
        ];
        $rangeOptions = [
            ['value' => '7', 'label' => __('ui.last_7_days')],
            ['value' => '30', 'label' => __('ui.last_30_days')],
        ];
    @endphp

    <div
        class="overview"
        x-data="{
            paketId: @js($selectedPaketId),
            kelasId: @js($selectedKelasId),
            range: @js((string) $range),
            activeTab: @js($tab),
            allClasses: @js($classesForJs),
            daily7: @js($daily7),
            daily30: @js($daily30),
            topStudents: @js($topStudents),
            hoveredPoint: null,
            hoveredBar: null,
            get filteredClassOptions() {
                const base = [{ value: '', label: @js(__('ui.all_classes')) }];
                const list = this.paketId
                    ? this.allClasses.filter(c => c.paket_id === String(this.paketId))
                    : this.allClasses;
                return base.concat(list);
            },
            get currentSeries() {
                return String(this.range) === '30' ? this.daily30 : this.daily7;
            },
            get seriesTotal() {
                return this.currentSeries.reduce((sum, item) => sum + Number(item.points || 0), 0);
            },
            get seriesMax() {
                const max = Math.max(...this.currentSeries.map(i => Number(i.points || 0)), 0);
                return max > 0 ? Math.ceil(max / 10) * 10 : 10;
            },
            get chartPoints() {
                const data = this.currentSeries;
                const n = data.length;
                if (n === 0) return [];
                const left = 36, right = 544, top = 16, bottom = 168;
                const width = right - left;
                const height = bottom - top;
                const maxVal = this.seriesMax;
                return data.map((d, idx) => {
                    const x = n === 1 ? (left + right) / 2 : left + (idx * width) / (n - 1);
                    const y = bottom - ((Number(d.points || 0) / maxVal) * height);
                    return { ...d, x: Math.round(x * 10) / 10, y: Math.round(y * 10) / 10, idx };
                });
            },
            get linePath() {
                const pts = this.chartPoints;
                if (pts.length === 0) return '';
                return pts.map((p, i) => (i === 0 ? 'M' : 'L') + p.x + ' ' + p.y).join(' ');
            },
            get areaPath() {
                const pts = this.chartPoints;
                if (pts.length === 0) return '';
                const first = pts[0], last = pts[pts.length - 1];
                return this.linePath + ' L' + last.x + ' 168 L' + first.x + ' 168 Z';
            },
            get topMax() {
                return Math.max(...this.topStudents.map(s => Number(s.total_points || 0)), 1);
            },
            onPaketChange(val) {
                this.paketId = String(val || '');
                if (this.kelasId) {
                    const ok = this.allClasses.some(c => c.value === String(this.kelasId) && (!this.paketId || c.paket_id === this.paketId));
                    if (!ok) this.kelasId = '';
                }
            }
        }"
        @custom-select-changed="
            if ($event.detail.name === 'paket_id') onPaketChange($event.detail.value);
            if ($event.detail.name === 'kelas_id') kelasId = String($event.detail.value || '');
            if ($event.detail.name === 'range') { range = String($event.detail.value || '7'); hoveredPoint = null; }
        "
    >
        {{-- Header --}}
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-navy-900 sm:text-[27px]">{{ __('ui.leaderboard') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('ui.leaderboard_subtitle') }}</p>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('admin.leaderboard.index') }}" class="admin-card">
            <input type="hidden" name="tab" :value="activeTab">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                <div class="grid gap-1.5">
                    <label class="text-xs font-semibold text-slate-600">{{ __('ui.package') }}</label>
                    <x-custom-select
                        name="paket_id"
                        :placeholder="__('ui.all_packages')"
                        :options="$paketOptions"
                        :value="$selectedPaketId"
                        model-expr="paketId"
                        :searchable="false"
                    />
                </div>
                <div class="grid gap-1.5">
                    <label class="text-xs font-semibold text-slate-600">{{ __('ui.class') }}</label>
                    <x-custom-select
                        name="kelas_id"
                        :placeholder="__('ui.all_classes')"
                        options-expr="filteredClassOptions"
                        model-expr="kelasId"
                        :value="$selectedKelasId"
                        :searchable="true"
                    />
                </div>
                <div class="grid gap-1.5">
                    <label class="text-xs font-semibold text-slate-600">{{ __('ui.time_range') }}</label>
                    <x-custom-select
                        name="range"
                        :placeholder="__('ui.last_7_days')"
                        :options="$rangeOptions"
                        :value="(string) $range"
                        model-expr="range"
                        :searchable="false"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="h-[44px] flex-1 rounded-xl bg-[#1860C3] px-4 text-sm font-semibold text-white transition duration-150 hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/40 motion-safe:active:scale-[0.98]"
                    >
                        {{ __('ui.apply_filter') }}
                    </button>
                    @if ($selectedPaketId !== '' || $selectedKelasId !== '')
                        <a
                            href="{{ route('admin.leaderboard.index', ['tab' => $tab, 'range' => $range]) }}"
                            class="grid h-[44px] place-items-center rounded-xl border border-[#E5ECF6] bg-white px-3.5 text-sm font-medium text-slate-600 transition duration-150 hover:border-[#71A9DB] hover:text-navy-900"
                        >
                            {{ __('ui.reset') }}
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- 4 Summary Cards --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 xl:gap-5">
            @foreach ($summaryCards as [$icon, $label, $val, $color, $bg])
                <div class="admin-card flex items-center gap-3 xl:gap-4">
                    <span class="metric-icon shrink-0" style="color: {{ $color }}; background: {{ $bg }}">
                        <x-admin-icon :name="$icon" class="h-6 w-6"/>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-[13px] font-medium text-slate-500">{{ $label }}</p>
                        <p class="text-[22px] font-bold leading-tight tracking-tight tabular-nums text-navy-900 sm:text-[26px]">{{ $val }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Charts Row --}}
        <div class="overview-grid">
            {{-- Line Chart: Daily Points Activity --}}
            <section class="admin-card min-w-0">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-navy-900">{{ __('ui.daily_points_activity') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            <span class="font-semibold tabular-nums text-navy-900" x-text="seriesTotal.toLocaleString('id-ID')"></span>
                            {{ __('ui.points') }} · <span x-text="String(range) === '30' ? @js(__('ui.last_30_days')) : @js(__('ui.last_7_days'))"></span> (WIB)
                        </p>
                    </div>
                    <div class="inline-flex rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] p-0.5" role="group" aria-label="{{ __('ui.time_range') }}">
                        <button
                            type="button"
                            @click="range = '7'; hoveredPoint = null"
                            class="rounded-lg px-2.5 py-1 text-xs font-semibold transition duration-150 focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/40"
                            :class="String(range) === '7' ? 'bg-white text-[#1860C3] shadow-xs' : 'text-slate-500 hover:text-navy-900'"
                        >
                            7H
                        </button>
                        <button
                            type="button"
                            @click="range = '30'; hoveredPoint = null"
                            class="rounded-lg px-2.5 py-1 text-xs font-semibold transition duration-150 focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/40"
                            :class="String(range) === '30' ? 'bg-white text-[#1860C3] shadow-xs' : 'text-slate-500 hover:text-navy-900'"
                        >
                            30H
                        </button>
                    </div>
                </div>

                <template x-if="seriesTotal > 0">
                    <div class="relative mt-4">
                        {{-- Tooltip --}}
                        <div
                            x-show="hoveredPoint !== null"
                            x-cloak
                            class="pointer-events-none absolute right-2 top-0 z-10 rounded-xl border border-[#E5ECF6] bg-navy-900 px-3 py-1.5 text-xs text-white shadow-sm"
                        >
                            <p class="font-semibold" x-text="hoveredPoint ? hoveredPoint.full_label : ''"></p>
                            <p class="tabular-nums text-blue-200">
                                <span x-text="hoveredPoint ? Number(hoveredPoint.points).toLocaleString('id-ID') : 0"></span> {{ __('ui.points') }}
                                · <span x-text="hoveredPoint ? hoveredPoint.count : 0"></span> {{ __('ui.activity') }}
                            </p>
                        </div>

                        <svg class="h-52 w-full overflow-visible" viewBox="0 0 560 198" role="img" aria-label="{{ __('ui.daily_points_activity') }}">
                            {{-- Horizontal Gridlines --}}
                            <template x-for="step in [0, 1, 2, 3, 4]" :key="step">
                                <g>
                                    <line
                                        x1="36" x2="544"
                                        :y1="168 - (step * 38)" :y2="168 - (step * 38)"
                                        stroke="#E5ECF6" stroke-width="1"
                                        :stroke-dasharray="step === 0 ? '' : '3 3'"
                                    />
                                    <text
                                        x="30" :y="172 - (step * 38)"
                                        text-anchor="end" fill="#64748B" font-size="10"
                                        x-text="Math.round((seriesMax / 4) * step)"
                                    ></text>
                                </g>
                            </template>

                            {{-- Area & Line --}}
                            <path :d="areaPath" fill="#1860C3" fill-opacity="0.08"/>
                            <path :d="linePath" fill="none" stroke="#1860C3" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>

                            {{-- Points & X labels --}}
                            <template x-for="(pt, idx) in chartPoints" :key="pt.date">
                                <g>
                                    <circle
                                        :cx="pt.x" :cy="pt.y"
                                        :r="hoveredPoint && hoveredPoint.date === pt.date ? 5.5 : (String(range) === '7' ? 4 : (pt.points > 0 ? 3 : 2))"
                                        :fill="hoveredPoint && hoveredPoint.date === pt.date ? '#F26B1D' : '#1860C3'"
                                        stroke="#FFFFFF" stroke-width="1.5"
                                        class="cursor-pointer transition-all duration-150"
                                        tabindex="0"
                                        @mouseenter="hoveredPoint = pt"
                                        @mouseleave="hoveredPoint = null"
                                        @focus="hoveredPoint = pt"
                                        @blur="hoveredPoint = null"
                                    />
                                    <text
                                        x-show="String(range) === '7' || idx === 0 || idx === chartPoints.length - 1 || idx % 5 === 0"
                                        :x="pt.x" y="188"
                                        text-anchor="middle" fill="#64748B" font-size="10"
                                        x-text="pt.label"
                                    ></text>
                                </g>
                            </template>
                        </svg>
                    </div>
                </template>

                <template x-if="seriesTotal === 0">
                    <div class="mt-4 grid h-52 place-items-center rounded-xl border border-dashed border-[#E5ECF6] bg-[#F7F9FC] p-4 text-center">
                        <div>
                            <p class="text-sm font-medium text-slate-600">{{ __('ui.no_chart_activity') }}</p>
                            <p class="mt-1 text-xs text-slate-400">{{ __('ui.no_points_yet') }}</p>
                        </div>
                    </div>
                </template>
            </section>

            {{-- Horizontal Bar Chart: Top 5 Students --}}
            <section class="admin-card min-w-0">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-navy-900">{{ __('ui.top_5_students') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('ui.highest_points_in_filter') }}</p>
                    </div>
                </div>

                <template x-if="topStudents.length > 0">
                    <div class="mt-4 space-y-3.5">
                        <template x-for="(student, idx) in topStudents" :key="student.user_id">
                            <div
                                class="group relative rounded-xl p-1.5 -mx-1.5 transition duration-150 hover:bg-[#F7F9FC]"
                                tabindex="0"
                                @mouseenter="hoveredBar = student"
                                @mouseleave="hoveredBar = null"
                                @focus="hoveredBar = student"
                                @blur="hoveredBar = null"
                            >
                                <div class="mb-1.5 flex items-center justify-between gap-2 text-[13px]">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <span
                                            class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-md text-[11px] font-bold tabular-nums"
                                            :class="idx === 0 ? 'bg-[#1860C3] text-white' : (idx < 3 ? 'bg-blue-100 text-[#1860C3]' : 'bg-slate-100 text-slate-600')"
                                            x-text="student.rank"
                                        ></span>
                                        <span class="truncate font-semibold text-navy-900" x-text="student.name"></span>
                                        <span class="hidden shrink-0 text-xs text-slate-400 sm:inline" x-text="'· ' + student.kelas_name"></span>
                                    </div>
                                    <span class="shrink-0 font-bold tabular-nums text-[#1860C3]" x-text="Number(student.total_points).toLocaleString('id-ID') + ' ' + @js(__('ui.points'))"></span>
                                </div>
                                <div class="h-2.5 w-full overflow-hidden rounded-full bg-[#EEF3FA]">
                                    <div
                                        class="h-full rounded-full transition-all duration-300"
                                        :class="idx === 0 ? 'bg-[#1860C3]' : (idx === 1 ? 'bg-[#22B5AA]' : (idx === 2 ? 'bg-[#F26B1D]' : 'bg-[#71A9DB]'))"
                                        :style="'width: ' + Math.max(6, Math.round((student.total_points / topMax) * 100)) + '%'"
                                    ></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="topStudents.length === 0">
                    <div class="mt-4 grid h-52 place-items-center rounded-xl border border-dashed border-[#E5ECF6] bg-[#F7F9FC] p-4 text-center">
                        <div>
                            <p class="text-sm font-medium text-slate-600">{{ __('ui.no_points_yet') }}</p>
                        </div>
                    </div>
                </template>
            </section>
        </div>

        {{-- Bottom Grid: Leaderboard (Tabs Poin / Streak) & Point History --}}
        <div class="overview-grid items-start">
            {{-- Leaderboard Card --}}
            <section class="admin-card min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-navy-900">{{ __('ui.leaderboard') }}</h2>
                    <div class="inline-flex rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] p-0.5" role="tablist">
                        <a
                            href="{{ route('admin.leaderboard.index', array_merge(request()->except('points_page', 'streak_page'), ['tab' => 'points'])) }}"
                            @click.prevent="activeTab = 'points'"
                            role="tab"
                            :aria-selected="(activeTab === 'points').toString()"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition duration-150 focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/40"
                            :class="activeTab === 'points' ? 'bg-white text-[#1860C3] shadow-xs' : 'text-slate-500 hover:text-navy-900'"
                        >
                            {{ __('ui.points') }}
                        </a>
                        <a
                            href="{{ route('admin.leaderboard.index', array_merge(request()->except('points_page', 'streak_page'), ['tab' => 'streak'])) }}"
                            @click.prevent="activeTab = 'streak'"
                            role="tab"
                            :aria-selected="(activeTab === 'streak').toString()"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition duration-150 focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/40"
                            :class="activeTab === 'streak' ? 'bg-white text-[#1860C3] shadow-xs' : 'text-slate-500 hover:text-navy-900'"
                        >
                            {{ __('ui.streak') }}
                        </a>
                    </div>
                </div>

                {{-- Tab: Poin --}}
                <div x-show="activeTab === 'points'" class="mt-4">
                    @if ($pointsBoard->isEmpty())
                        <p class="rounded-xl border border-dashed border-[#E5ECF6] bg-[#F7F9FC] p-5 text-center text-sm text-slate-500">{{ __('ui.no_points_yet') }}</p>
                    @else
                        <div class="space-y-2">
                            @foreach ($pointsBoard as $row)
                                @php $isTop3 = $row['rank'] <= 3; @endphp
                                <div class="flex items-center justify-between gap-3 rounded-xl border px-3.5 py-2.5 transition duration-150 {{ $isTop3 ? 'border-blue-100 bg-[#F7FAFF]' : 'border-transparent hover:bg-[#F7F9FC]' }}">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-sm font-bold tabular-nums {{ $row['rank'] === 1 ? 'bg-[#1860C3] text-white' : ($row['rank'] === 2 ? 'bg-[#22B5AA] text-white' : ($row['rank'] === 3 ? 'bg-[#F26B1D] text-white' : 'bg-slate-100 text-slate-600')) }}">
                                            {{ $row['rank'] }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm {{ $isTop3 ? 'font-bold text-navy-900' : 'font-medium text-navy-900' }}">{{ $row['name'] }}</p>
                                            <p class="truncate text-xs text-slate-500">{{ $row['paket_name'] }} · {{ $row['kelas_name'] }}</p>
                                        </div>
                                    </div>
                                    <span class="shrink-0 text-sm font-bold tabular-nums text-[#1860C3]">{{ number_format($row['total_points'], 0, ',', '.') }} {{ __('ui.points') }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-4">
                            <x-admin-pagination :pages="$pointsBoard"/>
                        </div>
                    @endif
                </div>

                {{-- Tab: Streak --}}
                <div x-show="activeTab === 'streak'" x-cloak class="mt-4">
                    @if ($streakBoard->isEmpty())
                        <p class="rounded-xl border border-dashed border-[#E5ECF6] bg-[#F7F9FC] p-5 text-center text-sm text-slate-500">{{ __('ui.no_points_yet') }}</p>
                    @else
                        <div class="space-y-2">
                            @foreach ($streakBoard as $row)
                                @php $isTop3 = $row['rank'] <= 3; @endphp
                                <div class="flex items-center justify-between gap-3 rounded-xl border px-3.5 py-2.5 transition duration-150 {{ $isTop3 ? 'border-amber-100 bg-[#FFFBF5]' : 'border-transparent hover:bg-[#F7F9FC]' }}">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-sm font-bold tabular-nums {{ $row['rank'] === 1 ? 'bg-[#F26B1D] text-white' : ($row['rank'] === 2 ? 'bg-[#1860C3] text-white' : ($row['rank'] === 3 ? 'bg-[#22B5AA] text-white' : 'bg-slate-100 text-slate-600')) }}">
                                            {{ $row['rank'] }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm {{ $isTop3 ? 'font-bold text-navy-900' : 'font-medium text-navy-900' }}">{{ $row['name'] }}</p>
                                            <p class="truncate text-xs text-slate-500">
                                                {{ __('ui.best_streak') }}: <strong class="tabular-nums text-navy-900">{{ $row['best_streak'] }} {{ __('ui.days') }}</strong>
                                                · <span class="tabular-nums">{{ number_format($row['total_points'], 0, ',', '.') }} {{ __('ui.points') }}</span>
                                            </p>
                                        </div>
                                    </div>
                                    <span class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-[#FEF1E8] px-2.5 py-1 text-xs font-bold tabular-nums text-[#C66A0A]">
                                        <x-admin-icon name="flame" class="h-3.5 w-3.5"/>
                                        {{ $row['current_streak'] }} {{ __('ui.days') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-4">
                            <x-admin-pagination :pages="$streakBoard"/>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Point History Card --}}
            <section class="admin-card min-w-0">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-navy-900">{{ __('ui.point_history') }}</h2>
                    <span class="text-xs text-slate-400">{{ number_format($history->total(), 0, ',', '.') }} {{ __('ui.activity') }}</span>
                </div>

                @if ($history->isEmpty())
                    <p class="mt-4 rounded-xl border border-dashed border-[#E5ECF6] bg-[#F7F9FC] p-5 text-center text-sm text-slate-500">{{ __('ui.no_points_yet') }}</p>
                @else
                    <div class="mt-4 divide-y divide-[#EEF3FA]">
                        @foreach ($history as $tx)
                            <div class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                        <p class="truncate text-sm font-semibold text-navy-900">{{ $tx->user?->name ?? '-' }}</p>
                                        <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">{{ $tx->activityLabel() }}</span>
                                    </div>
                                    @if ($tx->isRevoked())
                                        <p class="mt-0.5 break-words text-xs font-medium text-red-600">
                                            {{ __('ui.points_revoked') }}: {{ $tx->revoked_reason ?: $tx->reason }}
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-slate-400">
                                            {{ $tx->revoked_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                        </p>
                                    @else
                                        <p class="mt-0.5 break-words text-xs text-slate-600">{{ $tx->reason }}</p>
                                        <p class="mt-0.5 text-[11px] text-slate-400">
                                            {{ $tx->occurred_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                        </p>
                                    @endif
                                </div>
                                @if ($tx->isRevoked())
                                    <span class="shrink-0 rounded-lg bg-red-50 px-2.5 py-1 text-xs font-bold tabular-nums text-red-600 line-through">
                                        +{{ $tx->points }}
                                    </span>
                                @else
                                    <span class="shrink-0 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold tabular-nums text-emerald-700">
                                        +{{ $tx->points }}
                                    </span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-4">
                        <x-admin-pagination :pages="$history"/>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-admin-layout>
