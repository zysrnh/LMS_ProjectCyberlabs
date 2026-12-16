<x-siswa-dashboard :siswa="$siswa" title="Dashboard Ujian">
    @php
        $totalMapel = $ujianList->count();
        $berlangsungCount = $ujianList->filter(fn ($u) => ($attempts->get($u->id)?->status ?? null) === 'berlangsung')->count();
        $selesaiCount = $ujianList->filter(function ($u) use ($attempts) {
            $a = $attempts->get($u->id);
            return $a && in_array($a->status, ['selesai', 'menunggu_penilaian'], true);
        })->count();
        $belumCount = $totalMapel - $berlangsungCount - $selesaiCount;

        $nextUjian = $ujianList->first(function ($u) use ($attempts) {
            $a = $attempts->get($u->id);
            return !$a || $a->status === 'berlangsung';
        });

        $cardThemes = [
            ['bg' => 'bg-[#1860C3] border-[#1860C3]', 'badge' => 'bg-white/20 text-white', 'title' => 'text-white', 'sub' => 'text-white/80', 'btn' => 'bg-white text-[#1860C3] hover:bg-[#EEF5FC]'],
            ['bg' => 'bg-[#EEF5FC] border-[#71A9DB]/40', 'badge' => 'bg-white text-[#1860C3]', 'title' => 'text-[#1860C3]', 'sub' => 'text-[#3D80CB]', 'btn' => 'bg-[#1860C3] text-white hover:bg-[#3D80CB]'],
            ['bg' => 'bg-[#FFF6E8] border-[#FFBF6B]/50', 'badge' => 'bg-white text-[#9A5300]', 'title' => 'text-[#9A5300]', 'sub' => 'text-[#B86E00]', 'btn' => 'bg-[#FFBF6B] text-[#663600] hover:bg-[#f5b054]'],
            ['bg' => 'bg-[#FFF1E6] border-[#FFD6B3]', 'badge' => 'bg-white text-[#9A4200]', 'title' => 'text-[#9A4200]', 'sub' => 'text-[#B85914]', 'btn' => 'bg-[#3D80CB] text-white hover:bg-[#1860C3]'],
        ];
    @endphp

    <div
        x-data="{
            search: '',
            scrollCards(dir) {
                const el = this.$refs.slider;
                if (!el) return;
                el.scrollBy({ left: dir * 270, behavior: 'smooth' });
            }
        }"
        class="flex flex-1 flex-col gap-5 lg:min-h-0"
    >
        {{-- Baris 1: Judul + Search --}}
        <div class="flex shrink-0 flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="text-[22px] font-semibold text-navy-900 sm:text-[24px]">Dashboard Ujian</h1>

            <div class="relative w-full sm:w-72">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                </svg>
                <input
                    type="text"
                    x-model="search"
                    placeholder="Cari mata pelajaran..."
                    class="h-10 w-full rounded-xl border border-[#E5ECF6] bg-white pl-10 pr-4 text-[13px] text-gray-900 placeholder:text-gray-400 focus:border-[#1860C3] focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                >
            </div>
        </div>

        {{-- Baris 2: Slider Horizontal Kartu Mapel (persis gaya Mour) --}}
        <div class="shrink-0">
            <div class="mb-2.5 flex items-center justify-between">
                <h2 class="text-[15px] font-semibold text-navy-900">Ujian Tersedia</h2>
                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        @click="scrollCards(-1)"
                        class="flex h-8 w-8 items-center justify-center rounded-full border border-[#E5ECF6] bg-white text-gray-600 transition hover:border-[#71A9DB] hover:text-[#1860C3]"
                        aria-label="Geser kiri"
                    >
                        ‹
                    </button>
                    <button
                        type="button"
                        @click="scrollCards(1)"
                        class="flex h-8 w-8 items-center justify-center rounded-full border border-[#E5ECF6] bg-white text-gray-600 transition hover:border-[#71A9DB] hover:text-[#1860C3]"
                        aria-label="Geser kanan"
                    >
                        ›
                    </button>
                </div>
            </div>

            <div
                x-ref="slider"
                class="flex gap-3.5 overflow-x-auto pb-1 scroll-smooth"
                style="scrollbar-width: none;"
            >
                @forelse ($ujianList as $idx => $ujian)
                    @php
                        $attempt = $attempts->get($ujian->id);
                        $status = $attempt ? $attempt->status : 'belum';
                        $isDone = in_array($status, ['selesai', 'menunggu_penilaian'], true);
                        $isProgress = $status === 'berlangsung';
                        $totalSoal = $ujian->pg_count + $ujian->essay_count + ($ujian->video_count ?? 0);
                        $theme = $isDone
                            ? ['bg' => 'bg-white border-[#E5ECF6] opacity-75', 'badge' => 'bg-[#ECFDF3] text-success', 'title' => 'text-gray-700', 'sub' => 'text-gray-500', 'btn' => 'bg-gray-100 text-gray-400']
                            : $cardThemes[$idx % count($cardThemes)];
                    @endphp

                    @if ($isDone)
                        <div class="flex w-[240px] shrink-0 flex-col justify-between rounded-2xl border p-4 {{ $theme['bg'] }}">
                            <div>
                                <span class="inline-block rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $theme['badge'] }}">
                                    Selesai
                                </span>
                                <h3 class="mt-2.5 truncate text-[15px] font-semibold {{ $theme['title'] }}">
                                    {{ $ujian->mataPelajaran->nama }}
                                </h3>
                            </div>
                            <div class="mt-4 flex items-center justify-between">
                                <span class="text-[12px] tabular-nums {{ $theme['sub'] }}">
                                    {{ $totalSoal }} soal · {{ $ujian->durasi_menit }}m
                                </span>
                                <span class="flex h-7 w-7 items-center justify-center rounded-full text-[13px] {{ $theme['btn'] }}">✓</span>
                            </div>
                        </div>
                    @else
                        <form method="POST" action="{{ route('ujian.mulai', $ujian) }}" class="shrink-0">
                            @csrf
                            <button
                                type="submit"
                                class="flex h-full w-[240px] flex-col justify-between rounded-2xl border p-4 text-left transition duration-150 hover:-translate-y-0.5 {{ $theme['bg'] }}"
                            >
                                <div>
                                    <span class="inline-block rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $theme['badge'] }}">
                                        {{ $isProgress ? 'Berlangsung' : 'Siap dikerjakan' }}
                                    </span>
                                    <h3 class="mt-2.5 truncate text-[15px] font-semibold {{ $theme['title'] }}">
                                        {{ $ujian->mataPelajaran->nama }}
                                    </h3>
                                </div>
                                <div class="mt-4 flex items-center justify-between">
                                    <span class="text-[12px] font-medium tabular-nums {{ $theme['sub'] }}">
                                        {{ $totalSoal }} soal · {{ $ujian->durasi_menit }}m
                                    </span>
                                    <span class="flex h-7 w-7 items-center justify-center rounded-full text-[13px] font-semibold transition {{ $theme['btn'] }}">
                                        →
                                    </span>
                                </div>
                            </button>
                        </form>
                    @endif
                @empty
                    <div class="w-full rounded-2xl border border-[#E5ECF6] bg-white p-6 text-center text-[14px] text-gray-500">
                        Belum ada ujian aktif untuk kelas ini.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Baris 3: 2 Kolom Seimbang (Kiri: Ringkas Mulai Ujian, Kanan: Daftar Semua Mapel scroll internal) --}}
        <div class="grid flex-1 gap-4 lg:min-h-0 lg:grid-cols-12">
            {{-- Kiri: Card CTA & Progress --}}
            <div class="flex flex-col justify-between rounded-2xl border border-[#E5ECF6] bg-white p-5 lg:col-span-5">
                <div>
                    <span class="inline-block rounded-full bg-[#EEF5FC] px-3 py-1 text-[12px] font-medium text-[#1860C3]">
                        {{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}
                    </span>
                    <h2 class="mt-3 text-[19px] font-semibold leading-snug text-navy-900">
                        Selamat datang, {{ $siswa->name }}!
                    </h2>
                    <p class="mt-1.5 text-[13px] leading-relaxed text-gray-500">
                        @if ($belumCount + $berlangsungCount > 0)
                            Masih ada <strong class="text-[#1860C3]">{{ $belumCount + $berlangsungCount }} mapel</strong> yang perlu dikerjakan sesuai urutan jadwal guru.
                        @else
                            Semua mata pelajaran ujian sudah selesai dikerjakan!
                        @endif
                    </p>

                    <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl bg-[#F7F9FC] p-2.5">
                            <p class="text-[11px] text-gray-500">Total</p>
                            <p class="text-[18px] font-semibold tabular-nums text-navy-900">{{ $totalMapel }}</p>
                        </div>
                        <div class="rounded-xl bg-[#EEF5FC] p-2.5">
                            <p class="text-[11px] text-[#3D80CB]">Belum</p>
                            <p class="text-[18px] font-semibold tabular-nums text-[#1860C3]">{{ $belumCount + $berlangsungCount }}</p>
                        </div>
                        <div class="rounded-xl bg-[#ECFDF3] p-2.5">
                            <p class="text-[11px] text-success">Selesai</p>
                            <p class="text-[18px] font-semibold tabular-nums text-success">{{ $selesaiCount }}</p>
                        </div>
                    </div>
                </div>

                <div class="mt-5">
                    @if ($nextUjian)
                        <form method="POST" action="{{ route('ujian.mulai', $nextUjian) }}">
                            @csrf
                            <button
                                type="submit"
                                class="flex h-[44px] w-full items-center justify-center gap-2 rounded-full bg-[#1860C3] px-5 text-[13px] font-semibold text-white transition hover:bg-[#3D80CB]"
                            >
                                <span>Mulai {{ $nextUjian->mataPelajaran->nama }}</span>
                                <span aria-hidden="true">→</span>
                            </button>
                        </form>
                    @else
                        <a
                            href="{{ route('ujian.nilai') }}"
                            class="flex h-[44px] w-full items-center justify-center gap-2 rounded-full bg-[#1860C3] px-5 text-[13px] font-semibold text-white transition hover:bg-[#3D80CB]"
                        >
                            <span>Lihat Nilai Saya →</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Kanan: Daftar Semua Mapel (internal scroll) --}}
            <div class="flex flex-col rounded-2xl border border-[#E5ECF6] bg-white p-5 lg:col-span-7 lg:min-h-0">
                <div class="mb-3 flex shrink-0 items-center justify-between">
                    <h2 class="text-[15px] font-semibold text-navy-900">Semua Mata Pelajaran</h2>
                    <span class="text-[12px] text-gray-500">{{ $totalMapel }} mapel</span>
                </div>

                <div class="flex-1 divide-y divide-[#E5ECF6] overflow-y-auto pr-1">
                    @forelse ($ujianList as $ujian)
                        @php
                            $attempt = $attempts->get($ujian->id);
                            $status = $attempt ? $attempt->status : 'belum';
                            $isDone = in_array($status, ['selesai', 'menunggu_penilaian'], true);
                            $isProgress = $status === 'berlangsung';
                            $totalSoal = $ujian->pg_count + $ujian->essay_count + ($ujian->video_count ?? 0);
                            $mapelLower = strtolower($ujian->mataPelajaran->nama);
                        @endphp
                        <div
                            x-show="!search || {{ json_encode($mapelLower) }}.includes(search.toLowerCase())"
                            class="flex items-center justify-between gap-3 py-3 first:pt-1 last:pb-1"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-[14px] font-medium text-gray-900">{{ $ujian->mataPelajaran->nama }}</p>
                                <p class="text-[12px] tabular-nums text-gray-500">{{ $totalSoal }} soal · {{ $ujian->durasi_menit }} menit</p>
                            </div>

                            <div class="flex shrink-0 items-center gap-2.5">
                                @if ($isDone)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-[#ECFDF3] px-2.5 py-1 text-[12px] font-medium text-success">
                                        Selesai
                                    </span>
                                @elseif ($isProgress)
                                    <form method="POST" action="{{ route('ujian.mulai', $ujian) }}">
                                        @csrf
                                        <button type="submit" class="rounded-full bg-[#FFF6E8] px-3.5 py-1 text-[12px] font-semibold text-[#9A5300] transition hover:bg-[#FFBF6B]/50">
                                            Lanjutkan →
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('ujian.mulai', $ujian) }}">
                                        @csrf
                                        <button type="submit" class="rounded-full bg-[#EEF5FC] px-3.5 py-1 text-[12px] font-semibold text-[#1860C3] transition hover:bg-[#1860C3] hover:text-white">
                                            Mulai →
                                        </button>
                                    </form>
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
