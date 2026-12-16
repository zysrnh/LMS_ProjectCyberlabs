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

        $highlightUjian = $ujianList->filter(function ($u) use ($attempts) {
            $a = $attempts->get($u->id);
            return !$a || $a->status === 'berlangsung';
        })->take(3)->values();

        $cardThemes = [
            ['bg' => 'bg-[#EEF5FC] border-[#71A9DB]/40', 'title' => 'text-[#1860C3]', 'sub' => 'text-[#3D80CB]', 'btn' => 'bg-[#1860C3] text-white hover:bg-[#3D80CB]'],
            ['bg' => 'bg-[#FFF6E8] border-[#FFBF6B]/50', 'title' => 'text-[#9A5300]', 'sub' => 'text-[#B86E00]', 'btn' => 'bg-[#FFBF6B] text-[#663600] hover:bg-[#f5b054]'],
            ['bg' => 'bg-[#FFF1E6] border-[#FFD6B3]', 'title' => 'text-[#9A4200]', 'sub' => 'text-[#B85914]', 'btn' => 'bg-[#3D80CB] text-white hover:bg-[#1860C3]'],
        ];
    @endphp

    <div x-data="{ search: '' }">
        {{-- Top header + search --}}
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-[24px] font-semibold text-navy-900">Dashboard Ujian</h1>
                <p class="mt-0.5 text-[13px] text-gray-500">
                    {{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}
                </p>
            </div>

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

        {{-- Welcome Banner --}}
        <div class="mb-6 flex flex-col items-start justify-between gap-6 rounded-2xl border border-[#E5ECF6] bg-white p-6 sm:flex-row sm:items-center">
            <div class="max-w-lg">
                <span class="inline-block rounded-full bg-[#EEF5FC] px-3 py-1 text-[12px] font-medium text-[#1860C3]">
                    {{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}
                </span>
                <h2 class="mt-3 text-[20px] font-semibold text-navy-900">
                    Selamat datang kembali, {{ $siswa->name }}!
                </h2>
                <p class="mt-1 text-[14px] text-gray-500">
                    @if ($belumCount + $berlangsungCount > 0)
                        Masih ada <span class="font-semibold text-[#1860C3]">{{ $belumCount + $berlangsungCount }} mata pelajaran</span> yang siap dikerjakan.
                    @else
                        Keren! Semua mata pelajaran ujian sudah selesai kamu kerjakan.
                    @endif
                </p>
                @if ($nextUjian)
                    <form method="POST" action="{{ route('ujian.mulai', $nextUjian) }}" class="mt-4">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 rounded-full bg-[#1860C3] px-5 py-2.5 text-[13px] font-medium text-white transition hover:bg-[#3D80CB]"
                        >
                            <span>Mulai {{ $nextUjian->mataPelajaran->nama }}</span>
                            <span aria-hidden="true">→</span>
                        </button>
                    </form>
                @else
                    <a
                        href="{{ route('ujian.nilai') }}"
                        class="mt-4 inline-flex items-center gap-2 rounded-full bg-[#1860C3] px-5 py-2.5 text-[13px] font-medium text-white transition hover:bg-[#3D80CB]"
                    >
                        <span>Lihat Nilai</span>
                        <span aria-hidden="true">→</span>
                    </a>
                @endif
            </div>

            {{-- Ilustrasi flat pastel --}}
            <svg class="hidden h-28 w-40 shrink-0 sm:block" viewBox="0 0 180 120" fill="none" aria-hidden="true">
                <rect x="20" y="72" width="110" height="22" rx="6" fill="#1860C3"/>
                <rect x="28" y="77" width="94" height="12" rx="3" fill="#71A9DB"/>
                <rect x="30" y="48" width="110" height="22" rx="6" fill="#FFBF6B"/>
                <rect x="38" y="53" width="94" height="12" rx="3" fill="#FFD6B3"/>
                <rect x="44" y="18" width="88" height="34" rx="8" fill="#EEF5FC" stroke="#3D80CB" stroke-width="2.5"/>
                <circle cx="62" cy="35" r="5" fill="#1860C3"/>
                <rect x="74" y="30" width="44" height="4" rx="2" fill="#3D80CB"/>
                <rect x="74" y="38" width="32" height="4" rx="2" fill="#71A9DB"/>
                <circle cx="152" cy="24" r="7" fill="#FFD6B3"/>
                <circle cx="14" cy="36" r="4" fill="#71A9DB"/>
            </svg>
        </div>

        {{-- Ringkasan angka --}}
        <div class="mb-7 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-2xl border border-[#E5ECF6] bg-white p-4 sm:p-5">
                <p class="text-[13px] text-gray-500">Total mapel</p>
                <p class="mt-1 text-[24px] font-semibold tabular-nums text-navy-900">{{ $totalMapel }}</p>
            </div>

            <div class="rounded-2xl border border-[#E5ECF6] bg-white p-4 sm:p-5">
                <p class="text-[13px] text-gray-500">Belum dikerjakan</p>
                <p class="mt-1 text-[24px] font-semibold tabular-nums text-[#1860C3]">{{ $belumCount }}</p>
            </div>

            <div class="rounded-2xl border border-[#E5ECF6] bg-white p-4 sm:p-5">
                <p class="text-[13px] text-gray-500">Berlangsung</p>
                <p class="mt-1 text-[24px] font-semibold tabular-nums {{ $berlangsungCount > 0 ? 'text-[#B86E00]' : 'text-navy-900' }}">
                    {{ $berlangsungCount }}
                </p>
            </div>

            <div class="rounded-2xl border border-[#E5ECF6] bg-white p-4 sm:p-5">
                <p class="text-[13px] text-gray-500">Selesai</p>
                <p class="mt-1 text-[24px] font-semibold tabular-nums text-success">{{ $selesaiCount }}</p>
            </div>
        </div>

        {{-- 3 Kartu Highlight Mapel (Prioritas berikutnya) --}}
        @if ($highlightUjian->isNotEmpty())
            <div class="mb-7">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-[17px] font-semibold text-navy-900">Ujian Berikutnya</h2>
                    <span class="text-[12px] text-gray-500">Urutan sesuai jadwal guru</span>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($highlightUjian as $idx => $ujian)
                        @php
                            $theme = $cardThemes[$idx % count($cardThemes)];
                            $attempt = $attempts->get($ujian->id);
                            $isProgress = ($attempt?->status ?? null) === 'berlangsung';
                            $totalSoal = $ujian->pg_count + $ujian->essay_count + ($ujian->video_count ?? 0);
                        @endphp
                        <form method="POST" action="{{ route('ujian.mulai', $ujian) }}" class="h-full">
                            @csrf
                            <button
                                type="submit"
                                class="flex h-full w-full flex-col justify-between rounded-2xl border p-5 text-left transition duration-150 hover:-translate-y-0.5 {{ $theme['bg'] }}"
                            >
                                <div>
                                    <span class="inline-block rounded-full bg-white/80 px-2.5 py-0.5 text-[11px] font-semibold {{ $theme['sub'] }}">
                                        {{ $isProgress ? 'Sedang berlangsung' : 'Siap dikerjakan' }}
                                    </span>
                                    <h3 class="mt-3 text-[16px] font-semibold {{ $theme['title'] }}">
                                        {{ $ujian->mataPelajaran->nama }}
                                    </h3>
                                </div>
                                <div class="mt-5 flex items-center justify-between">
                                    <span class="text-[12px] font-medium tabular-nums {{ $theme['sub'] }}">
                                        {{ $totalSoal }} soal · {{ $ujian->durasi_menit }} menit
                                    </span>
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full text-[14px] font-semibold transition {{ $theme['btn'] }}">
                                        →
                                    </span>
                                </div>
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Daftar lengkap semua mata pelajaran --}}
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-[17px] font-semibold text-navy-900">Semua mata pelajaran</h2>
            <span class="text-[12px] text-gray-500">{{ $totalMapel }} mapel</span>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-[#E5ECF6] bg-white">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-[#E5ECF6] bg-[#F7F9FC] text-[12px] font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-5 py-3.5">Mata pelajaran</th>
                        <th class="px-5 py-3.5">Jumlah soal</th>
                        <th class="px-5 py-3.5">Durasi</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5ECF6] text-[14px]">
                    @forelse ($ujianList as $ujian)
                        @php
                            $attempt = $attempts->get($ujian->id);
                            $status = $attempt ? $attempt->status : 'belum';
                            $isDone = in_array($status, ['selesai', 'menunggu_penilaian'], true);
                            $isProgress = $status === 'berlangsung';
                            $totalSoal = $ujian->pg_count + $ujian->essay_count + ($ujian->video_count ?? 0);
                            $mapelLower = strtolower($ujian->mataPelajaran->nama);
                        @endphp
                        <tr
                            x-show="!search || {{ json_encode($mapelLower) }}.includes(search.toLowerCase())"
                            class="h-[56px] transition duration-150 hover:bg-[#F7F9FC]"
                        >
                            <td class="px-5 py-3 font-medium text-gray-900">{{ $ujian->mataPelajaran->nama }}</td>
                            <td class="px-5 py-3 tabular-nums text-gray-600">{{ $totalSoal }} soal</td>
                            <td class="px-5 py-3 tabular-nums text-gray-600">{{ $ujian->durasi_menit }} menit</td>
                            <td class="px-5 py-3">
                                @if ($isDone)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#ECFDF3] px-2.5 py-0.5 text-[12px] font-medium text-success">
                                        <span class="h-1.5 w-1.5 rounded-full bg-success"></span>
                                        Selesai
                                    </span>
                                @elseif ($isProgress)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFF6E8] px-2.5 py-0.5 text-[12px] font-medium text-[#B86E00]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#FFBF6B]"></span>
                                        Berlangsung
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#EEF5FC] px-2.5 py-0.5 text-[12px] font-medium text-[#1860C3]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#71A9DB]"></span>
                                        Belum
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                @if ($isDone)
                                    <span class="text-[13px] text-gray-400">Sudah dikerjakan</span>
                                @else
                                    <form method="POST" action="{{ route('ujian.mulai', $ujian) }}" class="inline">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="rounded-full bg-[#1860C3] px-4 py-1.5 text-[12px] font-medium text-white transition hover:bg-[#3D80CB]"
                                        >
                                            {{ $isProgress ? 'Lanjutkan →' : 'Mulai →' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-[14px] text-gray-500">
                                Belum ada ujian aktif untuk kelas ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-siswa-dashboard>
