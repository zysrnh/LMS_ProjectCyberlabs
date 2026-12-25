<x-siswa-dashboard :siswa="$siswa" :title="__('ui.leaderboard')">
    <div class="space-y-5 text-navy-900" x-data="{ activeTab: @js($tab) }">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight sm:text-[27px]">{{ __('ui.leaderboard') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $siswa->kelas?->paket?->nama }} · {{ $siswa->kelas?->nama }}</p>
            </div>
        </header>

        {{-- Student Summary Cards --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-2xl border border-blue-100 bg-white p-3.5">
                <p class="text-xs font-medium text-slate-500">{{ __('ui.total_points') }}</p>
                <p class="mt-1 text-xl font-bold tabular-nums text-navy-900">{{ number_format($mePoints['total_points'] ?? 0, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-blue-100 bg-white p-3.5">
                <p class="text-xs font-medium text-slate-500">{{ __('ui.class_rank') }}</p>
                <p class="mt-1 text-xl font-bold tabular-nums text-[#1860C3]">
                    @if ($mePoints)
                        #{{ $mePoints['rank'] }} <span class="text-xs font-medium text-slate-400">/ {{ $totalStudents }}</span>
                    @else
                        —
                    @endif
                </p>
            </div>
            <div class="rounded-2xl border border-blue-100 bg-white p-3.5">
                <p class="text-xs font-medium text-slate-500">{{ __('ui.active_streak') }}</p>
                <p class="mt-1 inline-flex items-center gap-1 text-xl font-bold tabular-nums text-[#C66A0A]">
                    <x-admin-icon name="flame" class="h-4 w-4"/>
                    {{ $mePoints['current_streak'] ?? 0 }} <span class="text-xs font-medium text-slate-500">{{ __('ui.days') }}</span>
                </p>
            </div>
            <div class="rounded-2xl border border-blue-100 bg-white p-3.5">
                <p class="text-xs font-medium text-slate-500">{{ __('ui.best_streak') }}</p>
                <p class="mt-1 text-xl font-bold tabular-nums text-navy-900">{{ $mePoints['best_streak'] ?? 0 }} <span class="text-xs font-medium text-slate-500">{{ __('ui.days') }}</span></p>
            </div>
        </div>

        {{-- Class Leaderboard Card with Tabs --}}
        <section class="rounded-2xl border border-blue-100 bg-white p-4 sm:p-5">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-bold text-navy-900">{{ __('ui.class_rank') }}</h2>
                <div class="inline-flex rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] p-0.5" role="tablist">
                    <button
                        type="button"
                        @click="activeTab = 'points'"
                        role="tab"
                        :aria-selected="(activeTab === 'points').toString()"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition duration-150 focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/40"
                        :class="activeTab === 'points' ? 'bg-white text-[#1860C3] shadow-xs' : 'text-slate-500 hover:text-navy-900'"
                    >
                        {{ __('ui.points') }}
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'streak'"
                        role="tab"
                        :aria-selected="(activeTab === 'streak').toString()"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition duration-150 focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/40"
                        :class="activeTab === 'streak' ? 'bg-white text-[#1860C3] shadow-xs' : 'text-slate-500 hover:text-navy-900'"
                    >
                        {{ __('ui.streak') }}
                    </button>
                </div>
            </div>

            {{-- Tab: Poin --}}
            <div x-show="activeTab === 'points'">
                @if ($topPoints->isEmpty())
                    <p class="rounded-xl border border-dashed border-[#E5ECF6] bg-[#F7F9FC] p-4 text-center text-sm text-slate-500">{{ __('ui.no_points_yet') }}</p>
                @else
                    <div class="space-y-2">
                        @foreach ($topPoints as $row)
                            @php
                                $isMe = $row['user_id'] === (int) $siswa->id;
                                $isTop3 = $row['rank'] <= 3;
                            @endphp
                            <div class="flex items-center justify-between gap-3 rounded-xl border px-3 py-2.5 transition duration-150 {{ $isMe ? 'border-blue-300 bg-blue-50/70 font-semibold' : ($isTop3 ? 'border-blue-100 bg-[#F7FAFF]' : 'border-transparent hover:bg-[#F7F9FC]') }}">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-sm font-bold tabular-nums {{ $row['rank'] === 1 ? 'bg-[#1860C3] text-white' : ($row['rank'] === 2 ? 'bg-[#22B5AA] text-white' : ($row['rank'] === 3 ? 'bg-[#F26B1D] text-white' : 'bg-slate-100 text-slate-700')) }}">
                                        {{ $row['rank'] }}
                                    </span>
                                    <span class="truncate text-sm text-navy-900">{{ $row['name'] }}</span>
                                </div>
                                <span class="shrink-0 text-sm font-bold tabular-nums text-[#1860C3]">{{ number_format($row['total_points'], 0, ',', '.') }} {{ __('ui.points') }}</span>
                            </div>
                        @endforeach
                    </div>

                    @if ($mePoints && ! $topPoints->contains('user_id', $mePoints['user_id']))
                        <div class="mt-3 border-t border-dashed border-blue-200 pt-3">
                            <p class="mb-2 text-xs font-semibold text-slate-500">{{ __('ui.your_position') }}</p>
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-blue-300 bg-blue-50/70 px-3 py-2.5 font-semibold">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#1860C3] text-sm font-bold tabular-nums text-white">{{ $mePoints['rank'] }}</span>
                                    <span class="truncate text-sm text-navy-900">{{ $mePoints['name'] }}</span>
                                </div>
                                <span class="shrink-0 text-sm font-bold tabular-nums text-[#1860C3]">{{ number_format($mePoints['total_points'], 0, ',', '.') }} {{ __('ui.points') }}</span>
                            </div>
                        </div>
                    @endif
                @endif
            </div>

            {{-- Tab: Streak --}}
            <div x-show="activeTab === 'streak'" x-cloak>
                @if ($topStreak->isEmpty())
                    <p class="rounded-xl border border-dashed border-[#E5ECF6] bg-[#F7F9FC] p-4 text-center text-sm text-slate-500">{{ __('ui.no_points_yet') }}</p>
                @else
                    <div class="space-y-2">
                        @foreach ($topStreak as $row)
                            @php
                                $isMe = $row['user_id'] === (int) $siswa->id;
                                $isTop3 = $row['rank'] <= 3;
                            @endphp
                            <div class="flex items-center justify-between gap-3 rounded-xl border px-3 py-2.5 transition duration-150 {{ $isMe ? 'border-amber-300 bg-amber-50/70 font-semibold' : ($isTop3 ? 'border-amber-100 bg-[#FFFBF5]' : 'border-transparent hover:bg-[#F7F9FC]') }}">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-sm font-bold tabular-nums {{ $row['rank'] === 1 ? 'bg-[#F26B1D] text-white' : ($row['rank'] === 2 ? 'bg-[#1860C3] text-white' : ($row['rank'] === 3 ? 'bg-[#22B5AA] text-white' : 'bg-slate-100 text-slate-700')) }}">
                                        {{ $row['rank'] }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm text-navy-900">{{ $row['name'] }}</p>
                                        <p class="text-xs text-slate-500">{{ __('ui.best_streak') }}: {{ $row['best_streak'] }} {{ __('ui.days') }} · {{ number_format($row['total_points'], 0, ',', '.') }} {{ __('ui.points') }}</p>
                                    </div>
                                </div>
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-[#FEF1E8] px-2.5 py-1 text-xs font-bold tabular-nums text-[#C66A0A]">
                                    <x-admin-icon name="flame" class="h-3.5 w-3.5"/>
                                    {{ $row['current_streak'] }} {{ __('ui.days') }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    @if ($meStreak && ! $topStreak->contains('user_id', $meStreak['user_id']))
                        <div class="mt-3 border-t border-dashed border-amber-200 pt-3">
                            <p class="mb-2 text-xs font-semibold text-slate-500">{{ __('ui.your_position') }}</p>
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50/70 px-3 py-2.5 font-semibold">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#F26B1D] text-sm font-bold tabular-nums text-white">{{ $meStreak['rank'] }}</span>
                                    <span class="truncate text-sm text-navy-900">{{ $meStreak['name'] }}</span>
                                </div>
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-[#FEF1E8] px-2.5 py-1 text-xs font-bold tabular-nums text-[#C66A0A]">
                                    <x-admin-icon name="flame" class="h-3.5 w-3.5"/>
                                    {{ $meStreak['current_streak'] }} {{ __('ui.days') }}
                                </span>
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        </section>

        {{-- Student Point History --}}
        <section class="rounded-2xl border border-blue-100 bg-white p-4 sm:p-5">
            <h2 class="mb-3 text-base font-bold text-navy-900">{{ __('ui.point_history') }}</h2>
            @if ($history->isEmpty())
                <p class="rounded-xl border border-dashed border-[#E5ECF6] bg-[#F7F9FC] p-4 text-center text-sm text-slate-500">{{ __('ui.no_points_yet') }}</p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($history as $tx)
                        <div class="flex items-start justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <span class="inline-block rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">{{ $tx->activityLabel() }}</span>
                                @if ($tx->isRevoked())
                                    <p class="mt-1 break-words text-sm font-medium text-red-600">{{ __('ui.points_revoked') }}: {{ $tx->revoked_reason ?: $tx->reason }}</p>
                                    <p class="mt-0.5 text-xs text-slate-400">{{ $tx->revoked_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                                @else
                                    <p class="mt-1 break-words text-sm font-medium text-navy-900">{{ $tx->reason }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $tx->occurred_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                                @endif
                            </div>
                            @if ($tx->isRevoked())
                                <span class="shrink-0 rounded-lg bg-red-50 px-2.5 py-1 text-xs font-bold tabular-nums text-red-600 line-through">+{{ $tx->points }}</span>
                            @else
                                <span class="shrink-0 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold tabular-nums text-emerald-700">+{{ $tx->points }}</span>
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
</x-siswa-dashboard>
