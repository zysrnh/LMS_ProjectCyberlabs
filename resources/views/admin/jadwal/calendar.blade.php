<section class="admin-card academic-calendar" aria-label="Kalender akademik">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2>Kalender akademik</h2>
            <p class="text-sm text-slate-600">{{ $calendar['month']->locale('id')->translatedFormat('F Y') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a class="academic-control" aria-label="Bulan sebelumnya" href="{{ request()->fullUrlWithQuery(['bulan' => $calendar['month']->subMonthNoOverflow()->format('Y-m')]) }}#kalender-akademik">
                <x-admin-icon name="next" class="h-4 w-4 rotate-180"/>
            </a>
            <a class="academic-control" href="{{ request()->fullUrlWithQuery(['bulan' => now('Asia/Jakarta')->format('Y-m')]) }}#kalender-akademik">Bulan ini</a>
            <a class="academic-control" aria-label="Bulan berikutnya" href="{{ request()->fullUrlWithQuery(['bulan' => $calendar['month']->addMonthNoOverflow()->format('Y-m')]) }}#kalender-akademik">
                <x-admin-icon name="next" class="h-4 w-4"/>
            </a>
        </div>
    </div>
    <div id="kalender-akademik" class="academic-calendar-layout">
        <div class="academic-calendar-grid">
            @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $label)
                <span class="academic-weekday">{{ $label }}</span>
            @endforeach
            @foreach($calendar['days'] as $day)
                <div @class(['academic-day', 'is-outside' => ! $day['current'], 'is-today' => $day['today']])>
                    <span>{{ $day['day'] }}</span>
                    @if($day['events']->isNotEmpty())
                        <span class="academic-day-dot" title="{{ $day['events']->pluck('title')->join(', ') }}" aria-label="{{ $day['events']->pluck('title')->join(', ') }}"></span>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="academic-events">
            <h3 class="font-semibold">Agenda bulan ini</h3>
            @forelse($calendar['events'] as $event)
                <div class="academic-event-row">
                    <strong>{{ $event->title }}</strong>
                    <span>{{ $event->starts_on->locale('id')->translatedFormat('j M') }}@if(!$event->starts_on->eq($event->ends_on)) – {{ $event->ends_on->locale('id')->translatedFormat('j M') }}@endif</span>
                    @if($event->description)<p>{{ $event->description }}</p>@endif
                    @if(request()->routeIs('admin.jadwal.index') && auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('admin.agenda.destroy', $event) }}" onsubmit="return confirm('Hapus agenda ini?')">
                            @csrf @method('DELETE')
                            <button class="academic-danger">Hapus agenda</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="mt-2 text-sm text-slate-500">Belum ada agenda bulan ini.</p>
            @endforelse
        </div>
    </div>
</section>
