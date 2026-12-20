<x-admin-layout>
    <x-slot:title>Ujian &amp; Soal</x-slot:title>

    <div class="mb-3.5 flex shrink-0 flex-wrap items-center justify-between gap-3">
        <h1 class="text-[22px] font-semibold text-navy-900 sm:text-[24px]">Ujian &amp; Soal</h1>

        @if (!auth()->user()->isPengawas() && $stage === 'ujian' && $ujianList && $ujianList->isNotEmpty())
            <button
                type="submit"
                form="form-urutan"
                class="ui-primary inline-flex h-[40px] items-center gap-2 rounded-xl bg-[#1860C3] px-4 text-[13px] font-semibold text-white shadow-sm transition-all duration-150 hover:-translate-y-0.5 hover:bg-[#3D80CB] hover:shadow active:translate-y-0 dark:bg-[#1D6CE0] dark:ring-1 dark:ring-sky-400/30 dark:hover:bg-[#257AF4]"
            >
                Simpan pengaturan
            </button>
        @endif
    </div>

    {{-- Breadcrumb + Cari cepat --}}
    <div class="mb-3.5 flex shrink-0 flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E5ECF6] bg-white px-4 py-2.5">
        <nav class="flex flex-wrap items-center gap-1.5 text-[13px]" aria-label="Breadcrumb">
            <a
                href="{{ route('admin.ujian.index') }}"
                class="rounded-lg px-2 py-1 font-medium transition {{ $stage === 'paket' ? 'bg-[#EEF5FC] font-semibold text-[#1860C3]' : 'text-gray-500 hover:bg-[#F7F9FC] hover:text-[#1860C3]' }}"
            >
                Semua Paket
            </a>

            @if ($selectedPaket)
                <span class="text-gray-300">›</span>
                <a
                    href="{{ route('admin.ujian.index', ['paket_id' => $selectedPaket->id]) }}"
                    class="rounded-lg px-2 py-1 font-medium transition {{ $stage === 'kelas' ? 'bg-[#EEF5FC] font-semibold text-[#1860C3]' : 'text-gray-500 hover:bg-[#F7F9FC] hover:text-[#1860C3]' }}"
                >
                    {{ $selectedPaket->nama }}
                </a>
            @endif

            @if ($selectedKelas)
                <span class="text-gray-300">›</span>
                <span class="rounded-lg bg-[#EEF5FC] px-2 py-1 font-semibold text-[#1860C3]">
                    {{ $selectedKelas->nama }}
                </span>
            @endif

            @if ($filters['q'] !== '')
                <span class="text-gray-300">›</span>
                <span class="rounded-lg bg-[#FFF6E8] px-2 py-1 font-semibold text-[#B86E00]">
                    Pencarian: "{{ $filters['q'] }}"
                </span>
            @endif
        </nav>

        <form method="GET" action="{{ route('admin.ujian.index') }}" class="flex w-full items-center gap-2 sm:w-auto">
            @if ($filters['paket_id'])
                <input type="hidden" name="paket_id" value="{{ $filters['paket_id'] }}">
            @endif
            @if ($filters['kelas_id'])
                <input type="hidden" name="kelas_id" value="{{ $filters['kelas_id'] }}">
            @endif
            <input
                type="text"
                name="q"
                value="{{ $filters['q'] }}"
                placeholder="Ketik nama mapel atau kelas..."
                class="h-[38px] w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-3 text-[13px] text-gray-900 placeholder:text-gray-400 transition focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30 sm:w-56"
            >
            <button
                type="submit"
                class="ui-primary h-[38px] shrink-0 rounded-xl bg-[#EEF5FC] px-3.5 text-[12.5px] font-semibold text-[#1860C3] transition hover:bg-[#1860C3] hover:text-white"
            >
                Cari
            </button>
            @if ($filters['q'] !== '')
                <a
                    href="{{ route('admin.ujian.index', array_filter(['paket_id' => $filters['paket_id'], 'kelas_id' => $filters['kelas_id']])) }}"
                    class="flex h-[38px] shrink-0 items-center rounded-xl border border-[#E5ECF6] px-3 text-[12.5px] font-medium text-gray-500 transition hover:bg-[#F7F9FC]"
                >
                    Reset
                </a>
            @endif
        </form>
    </div>

    @if ($stage === 'paket')
        {{-- Tahap 1: Card Paket A / B / C --}}
        <div class="grid flex-1 grid-cols-1 content-start gap-4 md:grid-cols-3">
            @foreach ($paketList as $paket)
                @php
                    $totalUjian = (int) ($paketUjianCounts->get($paket->id) ?? 0);
                @endphp
                <a
                    href="{{ route('admin.ujian.index', ['paket_id' => $paket->id]) }}"
                    class="group flex flex-col justify-between rounded-2xl border border-[#E5ECF6] bg-white p-5 transition-all duration-200 hover:-translate-y-0.5 hover:border-[#71A9DB] hover:shadow-sm"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#EEF5FC] text-[18px] font-bold text-[#1860C3] transition group-hover:bg-[#1860C3] group-hover:text-white">
                                {{ strtoupper(mb_substr(str_replace('Paket ', '', $paket->nama), 0, 1)) }}
                            </span>
                            <span class="rounded-full bg-[#F7F9FC] px-2.5 py-0.5 text-[11px] font-medium text-gray-500">
                                {{ $paket->kelas_count }} kelas
                            </span>
                        </div>

                        <h2 class="mt-4 text-[18px] font-bold text-navy-900 group-hover:text-[#1860C3]">
                            {{ $paket->nama }}
                        </h2>
                        <p class="mt-1 text-[13px] text-gray-500">
                            <span class="font-semibold text-gray-800">{{ $totalUjian }}</span> mata pelajaran ujian
                        </p>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-[#E5ECF6] pt-3 text-[12.5px] font-semibold text-[#1860C3]">
                        <span>Lihat kelas</span>
                        <span class="transition-transform duration-150 group-hover:translate-x-1">→</span>
                    </div>
                </a>
            @endforeach
        </div>
    @elseif ($stage === 'kelas')
        {{-- Tahap 2: Card Kelas --}}
        <div class="grid flex-1 grid-cols-1 content-start gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($kelasInPaket as $kelas)
                @php
                    $totalUjian = (int) ($kelasUjianCounts->get($kelas->id) ?? 0);
                @endphp
                <a
                    href="{{ route('admin.ujian.index', ['paket_id' => $selectedPaket->id, 'kelas_id' => $kelas->id]) }}"
                    class="group flex flex-col justify-between rounded-2xl border border-[#E5ECF6] bg-white p-4 transition-all duration-200 hover:-translate-y-0.5 hover:border-[#71A9DB] hover:shadow-sm"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EEF5FC] text-[14px] font-bold text-[#1860C3] transition group-hover:bg-[#1860C3] group-hover:text-white">
                                    {{ preg_replace('/\D+/', '', $kelas->nama) ?: 'K' }}
                                </span>
                                <h2 class="text-[15.5px] font-bold text-navy-900 group-hover:text-[#1860C3]">
                                    {{ $kelas->nama }}
                                </h2>
                            </div>
                            <span class="rounded-full bg-[#EEF5FC] px-2.5 py-0.5 text-[11.5px] font-semibold text-[#1860C3]">
                                {{ $totalUjian }} mapel
                            </span>
                        </div>
                    </div>

                    <div class="mt-3 flex items-center justify-between border-t border-[#E5ECF6] pt-2.5 text-[12px] font-semibold text-[#1860C3]">
                        <span>Lihat soal &amp; ujian</span>
                        <span class="transition-transform duration-150 group-hover:translate-x-1">→</span>
                    </div>
                </a>
            @endforeach
        </div>
    @else
        {{-- Tahap 3: Grid Card Ujian & Soal (compact 6 per halaman) --}}
        <form id="form-urutan" method="POST" action="{{ route('admin.ujian.urutan') }}" class="flex flex-1 flex-col justify-between lg:min-h-0">
            @csrf
            @method('PATCH')

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($ujianList as $ujian)
                    <div class="flex flex-col justify-between rounded-2xl border border-[#E5ECF6] bg-white p-3.5 transition-all duration-200 hover:border-[#71A9DB] hover:shadow-sm">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h2 class="truncate text-[14.5px] font-bold text-navy-900">
                                        {{ $ujian->mataPelajaran->nama }}
                                    </h2>
                                    <p class="truncate text-[11.5px] text-gray-500">
                                        {{ $ujian->paket->nama }} · {{ $ujian->kelas->nama }}
                                    </p>
                                </div>
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-medium {{ $ujian->is_active ? 'bg-[#ECFDF3] text-success' : 'bg-[#F7F9FC] text-gray-500' }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $ujian->is_active ? 'bg-success' : 'bg-gray-400' }}"></span>
                                    {{ $ujian->is_active ? 'Aktif' : 'Tutup' }}
                                </span>
                            </div>

                            <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full bg-[#EEF5FC] px-2.5 py-0.5 text-[11px] font-semibold text-[#1860C3]">
                                    {{ $ujian->pg_count }} PG
                                </span>
                                @if ($ujian->essay_count > 0)
                                    <span class="rounded-full bg-[#FFF6E8] px-2.5 py-0.5 text-[11px] font-semibold text-[#B86E00]">
                                        {{ $ujian->essay_count }} Essay
                                    </span>
                                @endif
                                @if ($ujian->video_count > 0)
                                    <span class="rounded-full bg-[#FFD6B3]/60 px-2.5 py-0.5 text-[11px] font-semibold text-[#9A5300]">
                                        {{ $ujian->video_count }} Video
                                    </span>
                                @endif
                                <span class="ml-auto text-[11.5px] tabular-nums text-gray-500">
                                    {{ $ujian->durasi_menit }} mnt
                                </span>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[#E5ECF6] pt-2.5">
                            <div class="flex items-center gap-2.5">
                                <label class="flex items-center gap-1 text-[11.5px] text-gray-500">
                                    <span>Urutan</span>
                                    <input
                                        type="number" @disabled(auth()->user()->isPengawas())
                                        min="1"
                                        max="99"
                                        name="urutan[{{ $ujian->id }}]"
                                        value="{{ $ujian->urutan }}"
                                        class="h-7 w-12 rounded-lg border border-[#E5ECF6] bg-[#F7F9FC] px-1.5 text-center text-[12px] font-semibold tabular-nums text-gray-800 focus:border-[#1860C3] focus:bg-white focus:outline-none"
                                    >
                                </label>

                                <label class="flex items-center gap-1 text-[11.5px] text-gray-500">
                                    <span>Waktu</span>
                                    <input
                                        type="number" @disabled(auth()->user()->isPengawas())
                                        min="1"
                                        max="300"
                                        name="durasi[{{ $ujian->id }}]"
                                        value="{{ $ujian->durasi_menit }}"
                                        class="h-7 w-14 rounded-lg border border-[#E5ECF6] bg-[#F7F9FC] px-1.5 text-center text-[12px] font-semibold tabular-nums text-gray-800 focus:border-[#1860C3] focus:bg-white focus:outline-none"
                                    >
                                    <span>mnt</span>
                                </label>
                            </div>

                            <a
                                href="{{ route('admin.ujian.show', $ujian) }}"
                                class="ui-primary inline-flex items-center gap-1 rounded-full bg-[#EEF5FC] px-3 py-1 text-[12px] font-semibold text-[#1860C3] transition hover:bg-[#1860C3] hover:text-white"
                            >
                                Lihat soal →
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full rounded-2xl border border-[#E5ECF6] bg-white px-5 py-10 text-center text-[14px] text-gray-500">
                        Belum ada data ujian.
                    </div>
                @endforelse
            </div>

            @if ($ujianList && $ujianList->hasPages())
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-[12.5px] text-gray-500">
                        Menampilkan {{ $ujianList->firstItem() }}–{{ $ujianList->lastItem() }} dari {{ $ujianList->total() }} ujian
                    </p>
                    <div class="flex items-center gap-1.5">
                        @if ($ujianList->onFirstPage())
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-300">‹</span>
                        @else
                            <a href="{{ $ujianList->previousPageUrl() }}" class="flex h-8 w-8 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-600 transition hover:border-[#71A9DB] hover:text-[#1860C3]">‹</a>
                        @endif

                        @for ($p = 1; $p <= $ujianList->lastPage(); $p++)
                            <a
                                href="{{ $ujianList->url($p) }}"
                                class="flex h-8 w-8 items-center justify-center rounded-xl text-[12.5px] font-semibold transition {{ $p === $ujianList->currentPage() ? 'bg-[#1860C3] text-white' : 'border border-[#E5ECF6] bg-white text-gray-700 hover:border-[#71A9DB] hover:text-[#1860C3]' }}"
                            >
                                {{ $p }}
                            </a>
                        @endfor

                        @if ($ujianList->hasMorePages())
                            <a href="{{ $ujianList->nextPageUrl() }}" class="flex h-8 w-8 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-600 transition hover:border-[#71A9DB] hover:text-[#1860C3]">›</a>
                        @else
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-300">›</span>
                        @endif
                    </div>
                </div>
            @endif
        </form>
    @endif
</x-admin-layout>
