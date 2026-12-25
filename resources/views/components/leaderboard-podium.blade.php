@props([
    'items',
    'mode' => 'points',
    'currentUserId' => null,
    'showClass' => true,
])

@php
    $collection = collect($items instanceof \Illuminate\Pagination\AbstractPaginator ? $items->items() : $items);
    $topThree = $collection->filter(fn (array $row) => (int) ($row['rank'] ?? 0) <= 3)->keyBy('rank');
    $rest = $collection->filter(fn (array $row) => (int) ($row['rank'] ?? 0) > 3)->values();
    $podiumOrder = collect([2, 1, 3])->map(fn (int $r) => $topThree->get($r))->filter()->values();
@endphp

@if ($podiumOrder->isNotEmpty())
    <div class="grid grid-cols-3 items-end gap-2 sm:gap-3">
        @foreach ($podiumOrder as $row)
            @php
                $rank = (int) $row['rank'];
                $isMe = $currentUserId !== null && (int) $row['user_id'] === (int) $currentUserId;
                $initials = collect(preg_split('/\s+/', trim((string) $row['name'])))
                    ->filter()
                    ->take(2)
                    ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->implode('');

                $cardStyles = match ($rank) {
                    1 => 'min-h-[168px] sm:min-h-[186px] border-[#1860C3] bg-[#F7FAFF]',
                    2 => 'min-h-[146px] sm:min-h-[162px] border-[#DCE6F5] bg-white',
                    default => 'min-h-[132px] sm:min-h-[146px] border-[#DCE6F5] bg-white',
                };
                $badgeStyles = match ($rank) {
                    1 => 'bg-[#F59E0B] text-white',
                    2 => 'bg-[#64748B] text-white',
                    default => 'bg-[#F26B1D] text-white',
                };
                $avatarStyles = match ($rank) {
                    1 => 'bg-[#1860C3] text-white',
                    2 => 'bg-[#22B5AA] text-white',
                    default => 'bg-[#FEF1E8] text-[#C66A0A]',
                };
            @endphp
            <div class="flex min-w-0 flex-col items-center justify-between rounded-2xl border px-2 py-3 text-center transition duration-150 motion-safe:hover:-translate-y-0.5 sm:px-3 sm:py-4 {{ $cardStyles }} {{ $isMe ? 'ring-2 ring-[#1860C3]/30' : '' }}">
                <div class="flex flex-col items-center gap-1.5">
                    @if ($rank === 1)
                        <x-admin-icon name="leaderboard" class="h-4 w-4 text-[#F59E0B] sm:h-5 sm:w-5"/>
                    @endif
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold tabular-nums sm:h-7 sm:w-7 {{ $badgeStyles }}">
                        {{ $rank }}
                    </span>
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-full text-xs font-bold sm:h-11 sm:w-11 sm:text-sm {{ $avatarStyles }}">
                        {{ $initials ?: 'S' }}
                    </span>
                </div>

                <div class="mt-2 w-full min-w-0">
                    <p class="truncate text-xs font-bold text-navy-900 sm:text-sm">{{ $row['name'] }}</p>
                    @if ($showClass)
                        <p class="truncate text-[10px] text-slate-500 sm:text-xs">{{ $row['kelas_name'] }}</p>
                    @endif
                </div>

                <div class="mt-2 w-full">
                    @if ($mode === 'streak')
                        <span class="inline-flex items-center justify-center gap-1 rounded-lg bg-[#FEF1E8] px-2 py-0.5 text-[11px] font-bold tabular-nums text-[#C66A0A] sm:text-xs">
                            <x-admin-icon name="flame" class="h-3 w-3"/>
                            {{ $row['current_streak'] }} {{ __('ui.days') }}
                        </span>
                        <p class="mt-0.5 truncate text-[10px] tabular-nums text-slate-400 sm:text-[11px]">
                            {{ __('ui.best_streak') }} {{ $row['best_streak'] }}h
                        </p>
                    @else
                        <p class="truncate text-xs font-bold tabular-nums text-[#1860C3] sm:text-sm">
                            {{ number_format($row['total_points'], 0, ',', '.') }}
                            <span class="text-[10px] font-semibold text-slate-500 sm:text-xs">{{ __('ui.points') }}</span>
                        </p>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif

@if ($rest->isNotEmpty())
    <div class="mt-3 space-y-2">
        @foreach ($rest as $row)
            @php $isMe = $currentUserId !== null && (int) $row['user_id'] === (int) $currentUserId; @endphp
            <div class="flex items-center justify-between gap-3 rounded-xl border px-3 py-2.5 transition duration-150 {{ $isMe ? ($mode === 'streak' ? 'border-amber-300 bg-amber-50/70 font-semibold' : 'border-blue-300 bg-blue-50/70 font-semibold') : 'border-[#EEF3FA] bg-white hover:bg-[#F7F9FC]' }}">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold tabular-nums text-slate-700">
                        {{ $row['rank'] }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-navy-900">{{ $row['name'] }}</p>
                        @if ($mode === 'streak')
                            <p class="truncate text-xs text-slate-500">
                                {{ __('ui.best_streak') }}: <strong class="tabular-nums text-navy-900">{{ $row['best_streak'] }} {{ __('ui.days') }}</strong>
                                · <span class="tabular-nums">{{ number_format($row['total_points'], 0, ',', '.') }} {{ __('ui.points') }}</span>
                            </p>
                        @elseif ($showClass)
                            <p class="truncate text-xs text-slate-500">{{ $row['paket_name'] }} · {{ $row['kelas_name'] }}</p>
                        @endif
                    </div>
                </div>
                @if ($mode === 'streak')
                    <span class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-[#FEF1E8] px-2.5 py-1 text-xs font-bold tabular-nums text-[#C66A0A]">
                        <x-admin-icon name="flame" class="h-3.5 w-3.5"/>
                        {{ $row['current_streak'] }} {{ __('ui.days') }}
                    </span>
                @else
                    <span class="shrink-0 text-sm font-bold tabular-nums text-[#1860C3]">{{ number_format($row['total_points'], 0, ',', '.') }} {{ __('ui.points') }}</span>
                @endif
            </div>
        @endforeach
    </div>
@endif
