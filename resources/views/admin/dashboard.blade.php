<x-admin-layout>
    <x-slot:title>Dashboard</x-slot:title>
    @php
        $submitted = $stats['selesai'] + $stats['menunggu'];
        $progress = $submitted ? round(100 * $stats['selesai'] / $submitted) : 0;
        $colors = ['#2266cb', '#22b5aa', '#ffb356', '#9773db', '#ea758d'];
        $offset = 0;
        $waiting = request()->boolean('menunggu');
        $scale = max(1, ceil(max($hours) / 4));
        $cards = [
            ['siswa', 'Total siswa', '#1860c3', '#eaf3ff'],
            ['guru', 'Total guru', '#0a918b', '#def8f3'],
            ['ujian', 'Total ujian', '#8159cb', '#f1ebff'],
            ['soal', 'Bank soal', '#c66a0a', '#fff2df'],
        ];
    @endphp
    <div class="overview">
        <div>
            <h1 class="text-2xl font-bold tracking-tight sm:text-[27px]">Halo, {{ auth()->user()->name }}!</h1>
            <p class="mt-1 text-sm text-slate-500">Ringkasan kegiatan belajar di PKBM CSBI</p>
        </div>
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 xl:gap-5">
            @foreach ($cards as [$key, $label, $color, $bg])
                <div class="admin-card flex flex-wrap items-center gap-3 xl:gap-4">
                    <span class="metric-icon" style="color: {{ $color }}; background: {{ $bg }}">
                        <x-admin-icon :name="$key === 'soal' ? 'paket' : $key" class="h-6 w-6"/>
                    </span>
                    <div>
                        <p class="text-[13px] font-medium text-slate-500">{{ $label }}</p>
                        <p class="text-[26px] font-bold leading-tight tracking-tight">{{ number_format($stats[$key], 0, ',', '.') }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="overview-grid">
            <section class="admin-card" id="grafik">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2>Aktivitas ujian</h2>
                        <p class="text-xs text-slate-500">{{ array_sum($hours) }} pengumpulan · Per jam (WIB)</p>
                    </div>
                    <form action="{{ route('admin.dashboard') }}#grafik">
                        <input class="overview-input" type="date" name="tanggal" aria-label="Tanggal aktivitas ujian" value="{{ $day->toDateString() }}" max="{{ now('Asia/Jakarta')->toDateString() }}" required onchange="if(this.validity.valid) this.form.requestSubmit()">
                        @if ($waiting)<input type="hidden" name="menunggu" value="1">@endif
                        <input type="hidden" name="cari" value="{{ $search }}">
                        <noscript><button>Tampilkan</button></noscript>
                    </form>
                </div>
                @if (array_sum($hours))
                    <div class="hour-chart">
                        @foreach (range(0, 4) as $step)
                            <div class="chart-line" style="bottom: {{ $step * 25 }}%"><span>{{ $scale * $step }}</span></div>
                        @endforeach
                        @foreach ($hours as $hour => $count)
                            <div class="hour-column" @if($count) tabindex="0" @endif aria-label="{{ $hour }}.00 WIB, {{ $count }} pengumpulan">
                                <span style="height: {{ $count * 25 / $scale }}%"></span>
                                @if ($hour % 3 === 0)<small>{{ sprintf('%02d', $hour) }}</small>@endif
                                @if ($count)<b style="bottom: {{ $count * 25 / $scale }}%">{{ sprintf('%02d', $hour) }}.00 · {{ $count }}</b>@endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="grid h-52 place-items-center text-sm text-slate-500">Belum ada pengumpulan pada tanggal ini.</p>
                @endif
            </section>
            <section class="admin-card">
                <h2>Distribusi siswa</h2>
                <p class="text-xs text-slate-500">{{ $stats['paket'] }} paket · {{ $stats['kelas'] }} kelas</p>
                <div class="distribution">
                    <div class="relative">
                        <svg class="w-full -rotate-90" viewBox="0 0 120 120" fill="none" stroke-width="14" aria-hidden="true">
                            <circle cx="60" cy="60" r="51" stroke="#eef3fa"/>
                            @foreach ($groups as $group)
                                @php($share = $group['count'] * 100 / max(1, $stats['siswa']))
                                @if ($share)
                                    <circle cx="60" cy="60" r="51" pathLength="100" stroke="{{ $colors[$loop->index % count($colors)] }}" stroke-dasharray="{{ $share }} 100" stroke-dashoffset="-{{ $offset }}"/>
                                @endif
                                @php($offset += $share)
                            @endforeach
                        </svg>
                        <div class="absolute inset-0 grid content-center text-center text-xs text-slate-500"><strong class="text-2xl text-navy-900">{{ $stats['siswa'] }}</strong>Siswa</div>
                    </div>
                    <div class="space-y-2">
                        @foreach ($groups as $group)
                            <a class="flex items-center gap-2 py-1 text-[13px] text-slate-600 hover:text-blue-700" href="{{ route('admin.siswa.index', ['paket_id' => $group['id']]) }}">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $colors[$loop->index % count($colors)] }}"></span>
                                {{ $group['name'] }} <strong class="ml-auto text-navy-900">{{ $group['count'] }}</strong>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>
        <div class="overview-grid items-start">
            <section class="admin-card" id="aktivitas">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2>{{ $waiting ? 'Menunggu penilaian' : 'Aktivitas terbaru' }}</h2>
                    <form class="relative" action="{{ route('admin.dashboard') }}#aktivitas">
                        <x-admin-icon name="search" class="absolute left-3 top-2.5 h-4 w-4 text-slate-500"/>
                        <input type="hidden" name="tanggal" value="{{ $day->toDateString() }}">
                        @if ($waiting)<input type="hidden" name="menunggu" value="1">@endif
                        <input class="overview-input" type="search" name="cari" aria-label="Cari siswa, kelas, atau mapel" placeholder="Cari siswa, kelas, mapel" value="{{ $search }}">
                    </form>
                </div>
                @if ($waiting || $search !== '')
                    <a class="text-xs font-semibold text-blue-700" href="{{ route('admin.dashboard', ['tanggal' => $day->toDateString()]) }}#aktivitas">Lihat semua aktivitas</a>
                @endif
                <div class="mt-3 divide-y divide-slate-100">
                    @forelse ($activity as $item)
                        <a class="activity-row" href="{{ route('admin.hasil.show', $item) }}">
                            <span class="min-w-0">
                                <strong class="block truncate">{{ $item->user->name }}</strong>
                                <span class="block truncate text-xs text-slate-500">{{ $item->ujian->mataPelajaran->nama }} · {{ $item->ujian->kelas->nama }}</span>
                            </span>
                            <span class="hidden text-xs text-slate-500 md:block">{{ $item->submitted_at->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j M, H.i') }} WIB</span>
                            <span @class(['rounded-full px-2.5 py-1 text-xs font-medium', 'bg-amber-50 text-amber-800' => $item->status !== 'selesai', 'bg-teal-50 text-teal-800' => $item->status === 'selesai'])>{{ $item->status === 'selesai' ? 'Dinilai' : 'Menunggu' }}</span>
                            <x-admin-icon name="next" class="h-4 w-4 text-slate-400"/>
                        </a>
                    @empty
                        <p class="py-8 text-center text-sm text-slate-500">{{ $search !== '' ? 'Tidak ada hasil yang cocok.' : 'Belum ada pengumpulan di daftar ini.' }}</p>
                    @endforelse
                </div>
                {{ $activity->fragment('aktivitas')->links() }}
            </section>
            <section class="admin-card">
                <h2>Perlu ditinjau</h2>
                <a class="review-row" href="{{ route('admin.dashboard', ['tanggal' => $day->toDateString(), 'menunggu' => 1]) }}#aktivitas">
                    <x-admin-icon name="clock" class="text-amber-600"/>Penilaian ujian <strong class="ml-auto">{{ $stats['menunggu'] }}</strong><x-admin-icon name="next" class="h-4 w-4"/>
                </a>
                @if ($stats['pendaftaran'] !== null)
                    <a class="review-row" href="{{ route('admin.siswa.index') }}">
                        <x-admin-icon name="add" class="text-blue-600"/>Pendaftaran siswa <strong class="ml-auto">{{ $stats['pendaftaran'] }}</strong><x-admin-icon name="next" class="h-4 w-4"/>
                    </a>
                @endif
                <div class="mt-5 flex items-center justify-between text-[13px] font-semibold">Progres penilaian <span class="text-blue-700">{{ $progress }}%</span></div>
                <div class="my-2 h-2 rounded-full bg-blue-50"><div class="h-full rounded-full bg-[#2266cb]" style="width: {{ $progress }}%"></div></div>
                <p class="text-xs text-slate-500">{{ $stats['selesai'] }} dari {{ $submitted }} pengumpulan sudah dinilai</p>
            </section>
        </div>
    </div>
</x-admin-layout>
