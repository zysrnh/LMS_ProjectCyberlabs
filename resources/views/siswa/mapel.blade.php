<x-siswa-dashboard :siswa="$siswa" :title="session('student_pin_id') ? 'Portal siswa' : 'Dashboard Ujian'">
    @if (session('student_pin_id'))
        <a class="mb-4 inline-flex items-center gap-3 rounded-xl bg-[#1860C3] px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-800" href="{{ rtrim(config('services.lms.url'), '/') }}/#course" target="_blank" rel="noopener">Buka materi di LMS <span aria-hidden="true">↗</span></a>
    @endif
    @php
        $totalMapel = $ujianList->count();
        $berlangsungCount = $ujianList->filter(fn ($u) => ($attempts->get($u->id)?->status ?? null) === 'berlangsung')->count();
        $selesaiCount = $ujianList->filter(function ($u) use ($attempts) {
            $a = $attempts->get($u->id);
            return $a && in_array($a->status, ['selesai', 'menunggu_penilaian'], true);
        })->count();
        $belumCount = $totalMapel - $berlangsungCount - $selesaiCount;
        $progressPct = $totalMapel > 0 ? (int) round(($selesaiCount / $totalMapel) * 100) : 0;

        $nextUjian = $ujianList->first(function ($u) use ($attempts) {
            $a = $attempts->get($u->id);
            return !$a || $a->status === 'berlangsung';
        });

        $cardThemes = [
            ['bg' => 'bg-[#1860C3] border-[#1860C3]', 'badge' => 'bg-white/20 text-white', 'dot' => 'bg-[#FFBF6B]', 'title' => 'text-white', 'sub' => 'text-white/80', 'btn' => 'bg-white text-[#1860C3] group-hover:bg-[#EEF5FC]'],
            ['bg' => 'bg-[#EEF5FC] border-[#71A9DB]/40', 'badge' => 'bg-white text-[#1860C3]', 'dot' => 'bg-[#3D80CB]', 'title' => 'text-[#1860C3]', 'sub' => 'text-[#3D80CB]', 'btn' => 'bg-[#1860C3] text-white group-hover:bg-[#3D80CB]'],
            ['bg' => 'bg-[#FFF6E8] border-[#FFBF6B]/50', 'badge' => 'bg-white text-[#9A5300]', 'dot' => 'bg-[#FFBF6B]', 'title' => 'text-[#9A5300]', 'sub' => 'text-[#B86E00]', 'btn' => 'bg-[#FFBF6B] text-[#663600] group-hover:bg-[#f5b054]'],
        ];
    @endphp

    <div
        x-data="{
            search: '',
            statusFilter: 'all',
            page: 0,
            perPage: 3,
            totalCards: {{ $totalMapel }},
            get totalPages() {
                return Math.max(1, Math.ceil(this.totalCards / this.perPage));
            },
            prevPage() {
                this.page = (this.page - 1 + this.totalPages) % this.totalPages;
            },
            nextPage() {
                this.page = (this.page + 1) % this.totalPages;
            }
        }"
        class="flex flex-1 flex-col gap-4 lg:h-full lg:min-h-0"
    >
        {{-- Baris 1: Judul + Search --}}
        <div class="animate-fade-up flex shrink-0 flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="text-[22px] font-semibold text-navy-900 sm:text-[24px]">Dashboard Ujian</h1>

            <div class="relative w-full sm:w-72">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                </svg>
                <input
                    type="text"
                    x-model="search"
                    placeholder="Cari mata pelajaran..."
                    class="h-10 w-full rounded-xl border border-[#E5ECF6] bg-white pl-10 pr-4 text-[13px] text-gray-900 placeholder:text-gray-400 transition duration-150 focus:border-[#1860C3] focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                >
            </div>
        </div>

        @if (session('error'))
            <div class="shrink-0 rounded-xl border border-[#FFBF6B] bg-[#FFF6E8] px-4 py-2.5 text-[13px] font-medium text-[#9A5300]">
                {{ session('error') }}
            </div>
        @endif

        {{-- Baris 2: Grid 3 Kartu Penuh (Proporsional tanpa kepotong) --}}
        <div class="animate-fade-up shrink-0" style="animation-delay: 50ms;">
            <div class="mb-2.5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <h2 class="text-[15px] font-semibold text-navy-900">Ujian Tersedia</h2>
                    <div x-show="totalPages > 1" class="flex items-center gap-1.5">
                        <template x-for="p in totalPages" :key="p">
                            <button
                                type="button"
                                @click="page = p - 1"
                                class="h-2 rounded-full transition-all duration-200"
                                :class="page === (p - 1) ? 'w-5 bg-[#1860C3]' : 'w-2 bg-[#71A9DB]/40 hover:bg-[#71A9DB]'"
                                :aria-label="'Halaman ' + p"
                            ></button>
                        </template>
                    </div>
                </div>

                <div x-show="totalPages > 1" class="flex items-center gap-1.5">
                    <button
                        type="button"
                        @click="prevPage()"
                        class="flex h-8 w-8 items-center justify-center rounded-full border border-[#E5ECF6] bg-white text-[16px] text-gray-600 transition duration-150 hover:scale-105 hover:border-[#71A9DB] hover:text-[#1860C3] active:scale-95"
                        aria-label="Sebelumnya"
                    >
                        ‹
                    </button>
                    <button
                        type="button"
                        @click="nextPage()"
                        class="flex h-8 w-8 items-center justify-center rounded-full border border-[#E5ECF6] bg-white text-[16px] text-gray-600 transition duration-150 hover:scale-105 hover:border-[#71A9DB] hover:text-[#1860C3] active:scale-95"
                        aria-label="Selanjutnya"
                    >
                        ›
                    </button>
                </div>
            </div>

            <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($ujianList as $idx => $ujian)
                    @php
                        $attempt = $attempts->get($ujian->id);
                        $status = $attempt ? $attempt->status : 'belum';
                        $isDone = in_array($status, ['selesai', 'menunggu_penilaian'], true);
                        $isUnlocked = $nextUjian && $nextUjian->id === $ujian->id;
                        $totalSoal = $ujian->pg_count + $ujian->essay_count + ($ujian->video_count ?? 0);
                        $theme = match (true) {
                            $isDone => ['bg' => 'bg-white border-[#E5ECF6] opacity-80', 'title' => 'text-gray-700', 'sub' => 'text-gray-500', 'btn' => 'bg-[#ECFDF3] text-success'],
                            $isUnlocked => $cardThemes[0],
                            default => ['bg' => 'bg-white border-[#E5ECF6] opacity-75', 'title' => 'text-gray-500', 'sub' => 'text-gray-400', 'btn' => 'bg-[#F7F9FC] text-gray-400'],
                        };
                    @endphp

                    <div
                        x-show="Math.floor({{ $idx }} / perPage) === page"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="h-full"
                    >
                        @if ($isDone)
                            <div class="flex h-full flex-col justify-between rounded-2xl border p-5 {{ $theme['bg'] }}">
                                <h3 class="truncate text-[16px] font-semibold {{ $theme['title'] }}">
                                    {{ $ujian->mataPelajaran->nama }}
                                </h3>
                                <div class="mt-5 flex items-center justify-between">
                                    <span class="text-[12px] tabular-nums {{ $theme['sub'] }}">
                                        {{ $totalSoal }} soal · {{ $ujian->durasi_menit }}m
                                    </span>
                                    <span class="flex h-7 w-7 items-center justify-center rounded-full text-[13px] {{ $theme['btn'] }}">✓</span>
                                </div>
                            </div>
                        @elseif ($isUnlocked)
                            <form method="POST" action="{{ route('ujian.mulai', $ujian) }}" class="h-full">
                                @csrf
                                <button
                                    type="submit"
                                    class="group flex h-full w-full flex-col justify-between rounded-2xl border p-5 text-left transition duration-200 hover:-translate-y-1 hover:shadow-md active:scale-[0.99] {{ $theme['bg'] }}"
                                >
                                    <h3 class="truncate text-[16px] font-semibold {{ $theme['title'] }}">
                                        {{ $ujian->mataPelajaran->nama }}
                                    </h3>
                                    <div class="mt-5 flex items-center justify-between">
                                        <span class="text-[12px] font-medium tabular-nums {{ $theme['sub'] }}">
                                            {{ $totalSoal }} soal · {{ $ujian->durasi_menit }}m
                                        </span>
                                        <span class="relative flex h-8 w-8 items-center justify-center rounded-full text-[14px] font-semibold transition-transform duration-200 group-hover:scale-110 active:scale-95 {{ $theme['btn'] }}">
                                            <span class="absolute inset-0 rounded-full bg-white/40 animate-ping" style="animation-duration: 2.6s;"></span>
                                            <span class="relative animate-nudge-x transition-transform duration-200 group-hover:translate-x-0.5">→</span>
                                        </span>
                                    </div>
                                </button>
                            </form>
                        @else
                            <div class="flex h-full cursor-not-allowed flex-col justify-between rounded-2xl border p-5 {{ $theme['bg'] }}" title="Selesaikan ujian sebelumnya terlebih dahulu">
                                <h3 class="truncate text-[16px] font-semibold {{ $theme['title'] }}">
                                    {{ $ujian->mataPelajaran->nama }}
                                </h3>
                                <div class="mt-5 flex items-center justify-between">
                                    <span class="text-[12px] tabular-nums {{ $theme['sub'] }}">
                                        {{ $totalSoal }} soal · {{ $ujian->durasi_menit }}m
                                    </span>
                                    <span class="flex h-7 w-7 items-center justify-center rounded-full {{ $theme['btn'] }}" aria-label="Terkunci">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                                        </svg>
                                    </span>
                                </div>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="col-span-full rounded-2xl border border-[#E5ECF6] bg-white p-6 text-center text-[14px] text-gray-500">
                        Belum ada ujian aktif untuk kelas ini.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Baris 3: 2 Kolom Seimbang (Kiri: Ringkas Mulai Ujian + Progress Bar, Kanan: Semua Mapel + Filter) --}}
        <div class="animate-fade-up grid flex-1 gap-4 lg:min-h-0 lg:grid-cols-12 lg:grid-rows-[minmax(0,1fr)]" style="animation-delay: 100ms;">
            {{-- Kiri: Card CTA & Progress --}}
            <div class="flex flex-col justify-between rounded-2xl border border-[#E5ECF6] bg-white p-5 transition-shadow duration-200 hover:shadow-sm lg:col-span-5 lg:h-full lg:min-h-0">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-block rounded-full bg-[#EEF5FC] px-3 py-1 text-[12px] font-medium text-[#1860C3]">
                            {{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}
                        </span>
                        <span class="text-[12px] font-semibold tabular-nums text-[#1860C3]">{{ $progressPct }}%</span>
                    </div>

                    <h2 class="mt-3 text-[19px] font-semibold leading-snug text-navy-900">
                        Selamat datang, {{ $siswa->name }}!
                    </h2>
                    <p class="mt-1 text-[13px] leading-relaxed text-gray-500">
                        @if ($belumCount + $berlangsungCount > 0)
                            Masih ada <strong class="text-[#1860C3]">{{ $belumCount + $berlangsungCount }} mapel</strong> yang perlu dikerjakan sesuai urutan jadwal guru.
                        @else
                            Semua mata pelajaran ujian sudah selesai dikerjakan!
                        @endif
                    </p>

                    {{-- Progress bar interaktif --}}
                    <div class="mt-3.5">
                        <div class="h-2 w-full overflow-hidden rounded-full bg-[#EEF5FC]">
                            <div
                                class="h-full rounded-full bg-[#1860C3] transition-all duration-500"
                                style="width: {{ $progressPct }}%"
                            ></div>
                        </div>
                    </div>

                    <div class="mt-3.5 grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl bg-[#F7F9FC] p-2.5 transition hover:bg-[#EEF5FC]/60">
                            <p class="text-[11px] text-gray-500">Total</p>
                            <p class="text-[18px] font-semibold tabular-nums text-navy-900">{{ $totalMapel }}</p>
                        </div>
                        <div class="rounded-xl bg-[#EEF5FC] p-2.5 transition hover:bg-[#71A9DB]/20">
                            <p class="text-[11px] text-[#3D80CB]">Belum</p>
                            <p class="text-[18px] font-semibold tabular-nums text-[#1860C3]">{{ $belumCount + $berlangsungCount }}</p>
                        </div>
                        <div class="rounded-xl bg-[#ECFDF3] p-2.5 transition hover:bg-[#ECFDF3]/80">
                            <p class="text-[11px] text-success">Selesai</p>
                            <p class="text-[18px] font-semibold tabular-nums text-success">{{ $selesaiCount }}</p>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    @if ($nextUjian)
                        <form method="POST" action="{{ route('ujian.mulai', $nextUjian) }}">
                            @csrf
                            <button
                                type="submit"
                                class="group flex h-[44px] w-full items-center justify-center gap-2 rounded-full bg-[#1860C3] px-5 text-[13px] font-semibold text-white transition duration-150 hover:-translate-y-0.5 hover:bg-[#3D80CB] hover:shadow-md active:translate-y-0 active:scale-[0.99]"
                            >
                                <span>Mulai {{ $nextUjian->mataPelajaran->nama }}</span>
                                <span class="transition-transform duration-150 group-hover:translate-x-1" aria-hidden="true">→</span>
                            </button>
                        </form>
                    @else
                        <a
                            href="{{ route('ujian.nilai') }}"
                            class="group flex h-[44px] w-full items-center justify-center gap-2 rounded-full bg-[#1860C3] px-5 text-[13px] font-semibold text-white transition duration-150 hover:-translate-y-0.5 hover:bg-[#3D80CB] hover:shadow-md active:scale-[0.99]"
                        >
                            <span>Lihat Nilai Saya</span>
                            <span class="transition-transform duration-150 group-hover:translate-x-1" aria-hidden="true">→</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Kanan: Daftar Semua Mapel + Filter Status --}}
            <div class="flex flex-col rounded-2xl border border-[#E5ECF6] bg-white p-5 transition-shadow duration-200 hover:shadow-sm lg:col-span-7 lg:h-full lg:min-h-0">
                <div class="mb-3 flex shrink-0 flex-wrap items-center justify-between gap-2">
                    <h2 class="text-[15px] font-semibold text-navy-900">Semua Mata Pelajaran</h2>

                    <div class="flex items-center gap-1 rounded-full bg-[#F7F9FC] p-1 text-[11px] font-medium">
                        <button
                            type="button"
                            @click="statusFilter = 'all'"
                            class="rounded-full px-2.5 py-1 transition"
                            :class="statusFilter === 'all' ? 'bg-[#1860C3] text-white' : 'text-gray-500 hover:text-navy-900'"
                        >
                            Semua ({{ $totalMapel }})
                        </button>
                        <button
                            type="button"
                            @click="statusFilter = 'todo'"
                            class="rounded-full px-2.5 py-1 transition"
                            :class="statusFilter === 'todo' ? 'bg-[#1860C3] text-white' : 'text-gray-500 hover:text-navy-900'"
                        >
                            Belum ({{ $belumCount + $berlangsungCount }})
                        </button>
                        <button
                            type="button"
                            @click="statusFilter = 'done'"
                            class="rounded-full px-2.5 py-1 transition"
                            :class="statusFilter === 'done' ? 'bg-success text-white' : 'text-gray-500 hover:text-navy-900'"
                        >
                            Selesai ({{ $selesaiCount }})
                        </button>
                    </div>
                </div>

                <div class="min-h-0 flex-1 divide-y divide-[#E5ECF6] overflow-y-auto pr-1">
                    @forelse ($ujianList as $ujian)
                        @php
                            $attempt = $attempts->get($ujian->id);
                            $status = $attempt ? $attempt->status : 'belum';
                            $isDone = in_array($status, ['selesai', 'menunggu_penilaian'], true);
                            $isProgress = $status === 'berlangsung';
                            $isUnlocked = $nextUjian && $nextUjian->id === $ujian->id;
                            $totalSoal = $ujian->pg_count + $ujian->essay_count + ($ujian->video_count ?? 0);
                            $mapelLower = strtolower($ujian->mataPelajaran->nama);
                            $filterCat = $isDone ? 'done' : 'todo';
                        @endphp
                        <div
                            x-show="(statusFilter === 'all' || statusFilter === '{{ $filterCat }}') && (!search || {{ json_encode($mapelLower) }}.includes(search.toLowerCase()))"
                            class="group flex items-center justify-between gap-3 rounded-xl px-2 py-2.5 transition duration-150 {{ $isUnlocked ? 'hover:bg-[#F7F9FC]' : '' }}"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-[14px] font-medium {{ $isDone || $isUnlocked ? 'text-gray-900' : 'text-gray-400' }} {{ $isUnlocked ? 'transition-colors group-hover:text-[#1860C3]' : '' }}">
                                    {{ $ujian->mataPelajaran->nama }}
                                </p>
                                <p class="text-[12px] tabular-nums {{ $isDone || $isUnlocked ? 'text-gray-500' : 'text-gray-400' }}">
                                    {{ $totalSoal }} soal · {{ $ujian->durasi_menit }} menit
                                </p>
                            </div>

                            <div class="flex shrink-0 items-center gap-2.5">
                                @if ($isDone)
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[#ECFDF3] text-[13px] font-semibold text-success" title="Selesai" aria-label="Selesai">
                                        ✓
                                    </span>
                                @elseif ($isUnlocked)
                                    <form method="POST" action="{{ route('ujian.mulai', $ujian) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            title="{{ $isProgress ? 'Lanjutkan ujian' : 'Mulai ujian' }}"
                                            aria-label="{{ $isProgress ? 'Lanjutkan ujian' : 'Mulai ujian' }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-full {{ $isProgress ? 'bg-[#FFF6E8] text-[#9A5300] hover:bg-[#FFBF6B]/50' : 'bg-[#EEF5FC] text-[#1860C3] hover:bg-[#1860C3] hover:text-white' }} text-[14px] font-semibold transition duration-200 group-hover:scale-110 active:scale-95"
                                        >
                                            <span class="animate-nudge-x transition-transform duration-200 group-hover:translate-x-0.5">→</span>
                                        </button>
                                    </form>
                                @else
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[#F7F9FC] text-gray-400" title="Terkunci — selesaikan ujian sebelumnya terlebih dahulu" aria-label="Terkunci">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                                        </svg>
                                    </span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-[13px] text-gray-500">
                            Belum ada ujian aktif untuk kelas ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-siswa-dashboard>
