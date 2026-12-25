<x-siswa-dashboard :siswa="$siswa" :title="__('ui.leaderboard')">
    <div class="space-y-5 text-navy-900">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight sm:text-[27px]">{{ __('ui.leaderboard') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $siswa->kelas?->paket?->nama }} · {{ $siswa->kelas?->nama }}</p>
            </div>
            @if ($me)
                <div class="rounded-xl border border-blue-100 bg-white px-4 py-2.5 text-right">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ __('ui.your_position') }}</p>
                    <p class="text-base font-bold tabular-nums text-[#1860C3]">#{{ $me['rank'] }} / {{ $totalStudents }} · {{ number_format($me['total_points']) }} {{ __('ui.points') }}</p>
                </div>
            @endif
        </header>

        <section class="rounded-2xl border border-blue-100 bg-white p-4 sm:p-5">
            <h2 class="mb-3 text-base font-bold text-navy-900">{{ __('ui.class_rank') }}</h2>
            @if ($board->isEmpty())
                <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">{{ __('ui.no_points_yet') }}</p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($board as $row)
                        @php $isMe = $row['user_id'] === (int) $siswa->id; @endphp
                        <div class="flex items-center justify-between gap-3 py-2.5 {{ $isMe ? 'rounded-xl bg-blue-50/70 px-3 -mx-3 font-semibold' : '' }}">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-sm font-bold tabular-nums {{ $row['rank'] <= 3 ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $row['rank'] }}
                                </span>
                                <span class="truncate text-sm text-navy-900">{{ $row['name'] }}</span>
                            </div>
                            <span class="shrink-0 text-sm font-bold tabular-nums text-[#1860C3]">{{ number_format($row['total_points']) }} {{ __('ui.points') }}</span>
                        </div>
                    @endforeach
                </div>

                @if ($me && ! $board->contains('user_id', $me['user_id']))
                    <div class="mt-3 border-t border-dashed border-blue-200 pt-3">
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-blue-50/70 px-3 py-2.5 font-semibold">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-700 text-sm font-bold tabular-nums text-white">{{ $me['rank'] }}</span>
                                <span class="truncate text-sm text-navy-900">{{ $me['name'] }}</span>
                            </div>
                            <span class="shrink-0 text-sm font-bold tabular-nums text-[#1860C3]">{{ number_format($me['total_points']) }} {{ __('ui.points') }}</span>
                        </div>
                    </div>
                @endif
            @endif
        </section>

        <section class="rounded-2xl border border-blue-100 bg-white p-4 sm:p-5">
            <h2 class="mb-3 text-base font-bold text-navy-900">{{ __('ui.point_history') }}</h2>
            @if ($history->isEmpty())
                <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">{{ __('ui.no_points_yet') }}</p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($history as $tx)
                        <div class="flex items-start justify-between gap-3 py-2.5">
                            <div class="min-w-0">
                                <p class="break-words text-sm font-medium text-navy-900">{{ $tx->reason }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $tx->occurred_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                            </div>
                            <span class="shrink-0 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold tabular-nums text-emerald-700">+{{ $tx->points }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-siswa-dashboard>
