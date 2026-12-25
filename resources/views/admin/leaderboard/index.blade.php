<x-app-layout :title="__('ui.leaderboard')">
    <div class="space-y-5 text-navy-900">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">{{ __('ui.leaderboard') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('ui.learning_points') }}</p>
            </div>
        </header>

        <form method="GET" action="{{ route('admin.leaderboard.index') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-blue-100 bg-white p-4">
            <label class="grid gap-1 text-xs font-semibold text-slate-600">
                {{ __('ui.all_packages') }}
                <select name="paket_id" class="rounded-xl border-blue-100 bg-slate-50 px-3 py-2 text-sm">
                    <option value="">{{ __('ui.all_packages') }}</option>
                    @foreach ($pakets as $paket)
                        <option value="{{ $paket->id }}" @selected($selectedPaketId === (int) $paket->id)>{{ $paket->nama }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1 text-xs font-semibold text-slate-600">
                {{ __('ui.all_classes') }}
                <select name="kelas_id" class="rounded-xl border-blue-100 bg-slate-50 px-3 py-2 text-sm">
                    <option value="">{{ __('ui.all_classes') }}</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected($selectedKelasId === (int) $class->id)>{{ $class->paket?->nama }} · {{ $class->nama }}</option>
                    @endforeach
                </select>
            </label>
            <button class="rounded-xl bg-blue-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-800">Filter</button>
        </form>

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="rounded-2xl border border-blue-100 bg-white p-4 sm:p-5">
                <h2 class="mb-3 text-base font-bold">{{ __('ui.leaderboard') }}</h2>
                @if ($board->isEmpty())
                    <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">{{ __('ui.no_points_yet') }}</p>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($board as $row)
                            <div class="flex items-center justify-between gap-3 py-2.5">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-sm font-bold tabular-nums {{ $row['rank'] <= 3 ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $row['rank'] }}</span>
                                    <span class="truncate text-sm font-medium">{{ $row['name'] }}</span>
                                </div>
                                <span class="shrink-0 text-sm font-bold tabular-nums text-[#1860C3]">{{ number_format($row['total_points']) }} {{ __('ui.points') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-2xl border border-blue-100 bg-white p-4 sm:p-5">
                <h2 class="mb-3 text-base font-bold">{{ __('ui.point_history') }}</h2>
                @if ($history->isEmpty())
                    <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">{{ __('ui.no_points_yet') }}</p>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($history as $tx)
                            <div class="flex items-start justify-between gap-3 py-2.5">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold">{{ $tx->user?->name ?? '-' }}</p>
                                    <p class="break-words text-xs text-slate-600">{{ $tx->reason }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-400">{{ $tx->occurred_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                                </div>
                                <span class="shrink-0 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold tabular-nums text-emerald-700">+{{ $tx->points }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
