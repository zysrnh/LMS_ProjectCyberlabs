<x-admin-layout>
    <x-slot:title>Hasil ujian</x-slot:title>

    <div class="mb-3.5 flex shrink-0 flex-wrap items-center justify-between gap-3">
        <h1 class="text-[22px] font-semibold text-navy-900 sm:text-[24px]">Hasil ujian</h1>

        <form method="POST" action="{{ route('admin.hasil.publishAll') }}">
            @csrf
            <input type="hidden" name="paket_id" value="{{ $filters['paket_id'] }}">
            <input type="hidden" name="kelas_id" value="{{ $filters['kelas_id'] }}">
            <input type="hidden" name="mata_pelajaran_id" value="{{ $filters['mata_pelajaran_id'] }}">
            <button
                type="submit"
                class="inline-flex h-[40px] items-center gap-2 rounded-full bg-[#1860C3] px-5 text-[13px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-[#3D80CB] hover:shadow-sm"
            >
                ✓ ACC tampilkan semua nilai selesai
            </button>
        </form>
    </div>

    {{-- Breadcrumb + Cari siswa ringkas --}}
    <div class="mb-3.5 flex shrink-0 flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E5ECF6] bg-white px-4 py-2.5">
        <nav class="flex flex-wrap items-center gap-1.5 text-[13px]" aria-label="Breadcrumb">
            <a
                href="{{ route('admin.hasil.index') }}"
                class="rounded-lg px-2 py-1 font-medium transition {{ $stage === 'paket' ? 'bg-[#EEF5FC] font-semibold text-[#1860C3]' : 'text-gray-500 hover:bg-[#F7F9FC] hover:text-[#1860C3]' }}"
            >
                Semua Paket
            </a>

            @if ($selectedPaket)
                <span class="text-gray-300">›</span>
                <a
                    href="{{ route('admin.hasil.index', ['paket_id' => $selectedPaket->id]) }}"
                    class="rounded-lg px-2 py-1 font-medium transition {{ $stage === 'kelas' ? 'bg-[#EEF5FC] font-semibold text-[#1860C3]' : 'text-gray-500 hover:bg-[#F7F9FC] hover:text-[#1860C3]' }}"
                >
                    {{ $selectedPaket->nama }}
                </a>
            @endif

            @if ($selectedKelas)
                <span class="text-gray-300">›</span>
                <a
                    href="{{ route('admin.hasil.index', ['paket_id' => $selectedPaket->id, 'kelas_id' => $selectedKelas->id]) }}"
                    class="rounded-lg px-2 py-1 font-medium transition {{ $stage === 'mapel' ? 'bg-[#EEF5FC] font-semibold text-[#1860C3]' : 'text-gray-500 hover:bg-[#F7F9FC] hover:text-[#1860C3]' }}"
                >
                    {{ $selectedKelas->nama }}
                </a>
            @endif

            @if ($selectedMapel)
                <span class="text-gray-300">›</span>
                <span class="rounded-lg bg-[#EEF5FC] px-2 py-1 font-semibold text-[#1860C3]">
                    {{ $selectedMapel->nama }}
                </span>
            @endif

            @if ($filters['q'] !== '')
                <span class="text-gray-300">›</span>
                <span class="rounded-lg bg-[#FFF6E8] px-2 py-1 font-semibold text-[#B86E00]">
                    Pencarian: "{{ $filters['q'] }}"
                </span>
            @endif
        </nav>

        <form method="GET" action="{{ route('admin.hasil.index') }}" class="flex w-full items-center gap-2 sm:w-auto">
            @if ($filters['paket_id'])
                <input type="hidden" name="paket_id" value="{{ $filters['paket_id'] }}">
            @endif
            @if ($filters['kelas_id'])
                <input type="hidden" name="kelas_id" value="{{ $filters['kelas_id'] }}">
            @endif
            @if ($filters['mata_pelajaran_id'])
                <input type="hidden" name="mata_pelajaran_id" value="{{ $filters['mata_pelajaran_id'] }}">
            @endif
            <input
                type="text"
                name="q"
                value="{{ $filters['q'] }}"
                placeholder="Cari nama siswa..."
                class="h-[38px] w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-3 text-[13px] text-gray-900 placeholder:text-gray-400 transition focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30 sm:w-52"
            >
            <button
                type="submit"
                class="h-[38px] shrink-0 rounded-xl bg-[#EEF5FC] px-3.5 text-[12.5px] font-semibold text-[#1860C3] transition hover:bg-[#1860C3] hover:text-white"
            >
                Cari
            </button>
            @if ($filters['q'] !== '')
                <a
                    href="{{ route('admin.hasil.index', array_filter(['paket_id' => $filters['paket_id'], 'kelas_id' => $filters['kelas_id'], 'mata_pelajaran_id' => $filters['mata_pelajaran_id']])) }}"
                    class="flex h-[38px] shrink-0 items-center rounded-xl border border-[#E5ECF6] px-3 text-[12.5px] font-medium text-gray-500 transition hover:bg-[#F7F9FC]"
                >
                    Reset
                </a>
            @endif
        </form>
    </div>

    @if ($stage === 'paket')
        {{-- Level 1: Pilih Paket A / B / C --}}
        <div class="grid flex-1 grid-cols-1 content-start gap-4 md:grid-cols-3">
            @foreach ($paketList as $paket)
                @php
                    $st = $paketStats->get($paket->id);
                    $total = (int) ($st->total ?? 0);
                    $menunggu = (int) ($st->menunggu ?? 0);
                    $selesai = (int) ($st->selesai ?? 0);
                @endphp
                <a
                    href="{{ route('admin.hasil.index', ['paket_id' => $paket->id]) }}"
                    class="group flex flex-col justify-between rounded-2xl border border-[#E5ECF6] bg-white p-5 transition-all duration-200 hover:-translate-y-0.5 hover:border-[#71A9DB] hover:shadow-sm"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#EEF5FC] text-[18px] font-bold text-[#1860C3] transition group-hover:bg-[#1860C3] group-hover:text-white">
                                {{ strtoupper(mb_substr(str_replace('Paket ', '', $paket->nama), 0, 1)) }}
                            </span>
                            @if ($menunggu > 0)
                                <span class="rounded-full bg-[#FFF6E8] px-2.5 py-0.5 text-[11px] font-semibold text-[#B86E00]">
                                    {{ $menunggu }} perlu dinilai
                                </span>
                            @else
                                <span class="rounded-full bg-[#F7F9FC] px-2.5 py-0.5 text-[11px] font-medium text-gray-500">
                                    {{ $paket->kelas_count }} kelas
                                </span>
                            @endif
                        </div>

                        <h2 class="mt-4 text-[18px] font-bold text-navy-900 group-hover:text-[#1860C3]">
                            {{ $paket->nama }}
                        </h2>
                        <p class="mt-0.5 text-[12.5px] text-gray-500">
                            Pilih kelas di {{ $paket->nama }}
                        </p>

                        <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-xl bg-[#F7F9FC] px-2 py-2">
                                <p class="text-[10px] font-medium uppercase text-gray-400">Total</p>
                                <p class="text-[15px] font-bold tabular-nums text-gray-800">{{ $total }}</p>
                            </div>
                            <div class="rounded-xl bg-[#EEF5FC]/70 px-2 py-2">
                                <p class="text-[10px] font-medium uppercase text-[#1860C3]">Nilai</p>
                                <p class="text-[15px] font-bold tabular-nums text-[#1860C3]">{{ $menunggu }}</p>
                            </div>
                            <div class="rounded-xl bg-[#ECFDF3]/80 px-2 py-2">
                                <p class="text-[10px] font-medium uppercase text-success">Selesai</p>
                                <p class="text-[15px] font-bold tabular-nums text-success">{{ $selesai }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-[#E5ECF6] pt-3 text-[12.5px] font-semibold text-[#1860C3]">
                        <span>Lihat kelas</span>
                        <span class="transition-transform duration-150 group-hover:translate-x-1">→</span>
                    </div>
                </a>
            @endforeach
        </div>
    @elseif ($stage === 'kelas')
        {{-- Level 2: Pilih Kelas dalam Paket --}}
        <div class="grid flex-1 grid-cols-1 content-start gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($kelasList as $kelas)
                @php
                    $st = $kelasStats->get($kelas->id);
                    $total = (int) ($st->total ?? 0);
                    $menunggu = (int) ($st->menunggu ?? 0);
                    $selesai = (int) ($st->selesai ?? 0);
                @endphp
                <a
                    href="{{ route('admin.hasil.index', ['paket_id' => $selectedPaket->id, 'kelas_id' => $kelas->id]) }}"
                    class="group flex flex-col justify-between rounded-2xl border border-[#E5ECF6] bg-white p-4 transition-all duration-200 hover:-translate-y-0.5 hover:border-[#71A9DB] hover:shadow-sm"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EEF5FC] text-[14px] font-bold text-[#1860C3] transition group-hover:bg-[#1860C3] group-hover:text-white">
                                {{ preg_replace('/\D+/', '', $kelas->nama) ?: 'K' }}
                            </span>
                            @if ($menunggu > 0)
                                <span class="rounded-full bg-[#FFF6E8] px-2.5 py-0.5 text-[11px] font-semibold text-[#B86E00]">
                                    {{ $menunggu }} perlu dinilai
                                </span>
                            @elseif ($total > 0)
                                <span class="rounded-full bg-[#ECFDF3] px-2.5 py-0.5 text-[11px] font-medium text-success">
                                    {{ $selesai }} selesai
                                </span>
                            @else
                                <span class="rounded-full bg-[#F7F9FC] px-2.5 py-0.5 text-[11px] text-gray-400">
                                    Belum ada hasil
                                </span>
                            @endif
                        </div>

                        <h2 class="mt-3 text-[16px] font-bold text-navy-900 group-hover:text-[#1860C3]">
                            {{ $kelas->nama }}
                        </h2>
                        <p class="mt-0.5 text-[12px] text-gray-500">
                            {{ $total }} pengerjaan tercatat
                        </p>
                    </div>

                    <div class="mt-3 flex items-center justify-between border-t border-[#E5ECF6] pt-2.5 text-[12px] font-semibold text-[#1860C3]">
                        <span>Pilih mata pelajaran</span>
                        <span class="transition-transform duration-150 group-hover:translate-x-1">→</span>
                    </div>
                </a>
            @endforeach
        </div>
    @elseif ($stage === 'mapel')
        {{-- Level 3: Pilih Mata Pelajaran dalam Kelas --}}
        <div class="grid flex-1 grid-cols-1 content-start gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($ujianCards as $ujian)
                @php
                    $st = $ujianStats->get($ujian->id);
                    $total = (int) ($st->total ?? 0);
                    $menunggu = (int) ($st->menunggu ?? 0);
                    $selesai = (int) ($st->selesai ?? 0);
                @endphp
                <a
                    href="{{ route('admin.hasil.index', ['paket_id' => $selectedPaket->id, 'kelas_id' => $selectedKelas->id, 'mata_pelajaran_id' => $ujian->mata_pelajaran_id]) }}"
                    class="group flex flex-col justify-between rounded-2xl border border-[#E5ECF6] bg-white p-3.5 transition-all duration-200 hover:-translate-y-0.5 hover:border-[#71A9DB] hover:shadow-sm"
                >
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="text-[14.5px] font-bold text-navy-900 group-hover:text-[#1860C3]">
                                {{ $ujian->mataPelajaran->nama }}
                            </h2>
                            @if ($menunggu > 0)
                                <span class="shrink-0 rounded-full bg-[#FFF6E8] px-2 py-0.5 text-[11px] font-semibold text-[#B86E00]">
                                    {{ $menunggu }} perlu nilai
                                </span>
                            @endif
                        </div>

                        <div class="mt-2.5 grid grid-cols-3 gap-1.5 text-center">
                            <div class="rounded-xl bg-[#F7F9FC] px-1.5 py-1.5">
                                <p class="text-[10px] font-medium uppercase text-gray-400">Total</p>
                                <p class="text-[13.5px] font-bold tabular-nums text-gray-800">{{ $total }}</p>
                            </div>
                            <div class="rounded-xl bg-[#EEF5FC]/70 px-1.5 py-1.5">
                                <p class="text-[10px] font-medium uppercase text-[#1860C3]">Nilai</p>
                                <p class="text-[13.5px] font-bold tabular-nums text-[#1860C3]">{{ $menunggu }}</p>
                            </div>
                            <div class="rounded-xl bg-[#ECFDF3]/80 px-1.5 py-1.5">
                                <p class="text-[10px] font-medium uppercase text-success">Selesai</p>
                                <p class="text-[13.5px] font-bold tabular-nums text-success">{{ $selesai }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-2.5 flex items-center justify-between border-t border-[#E5ECF6] pt-2 text-[11.5px] font-semibold text-[#1860C3]">
                        <span>Lihat hasil siswa</span>
                        <span class="transition-transform duration-150 group-hover:translate-x-1">→</span>
                    </div>
                </a>
            @empty
                <div class="col-span-full rounded-2xl border border-[#E5ECF6] bg-white px-5 py-10 text-center text-[14px] text-gray-500">
                    Belum ada mata pelajaran aktif di {{ $selectedKelas->nama }}.
                </div>
            @endforelse
        </div>
    @else
        {{-- Level 4: Hasil Siswa (6 per halaman, AJAX pagination fixed) --}}
        <div
            id="hasil-table-wrap"
            x-data="{
                loadingPage: false,
                async goPage(url) {
                    if (!url || this.loadingPage) return;
                    this.loadingPage = true;
                    const wrap = document.getElementById('hasil-table-wrap');
                    try {
                        const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                        const html = await res.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const nextWrap = doc.getElementById('hasil-table-wrap');
                        if (wrap && nextWrap) {
                            wrap.innerHTML = nextWrap.innerHTML;
                            window.history.pushState({}, '', url);
                        } else {
                            window.location.href = url;
                        }
                    } catch (e) {
                        window.location.href = url;
                    } finally {
                        this.loadingPage = false;
                    }
                }
            }"
            :class="loadingPage ? 'opacity-60' : 'opacity-100'"
            class="flex flex-1 flex-col justify-between transition-opacity duration-200 lg:min-h-0"
        >
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($attempts as $attempt)
                    @php
                        $siswaInitial = strtoupper(mb_substr($attempt->user->name ?? 'S', 0, 1));
                    @endphp
                    <a
                        href="{{ route('admin.hasil.show', $attempt) }}"
                        class="group flex flex-col justify-between rounded-2xl border border-[#E5ECF6] bg-white p-3.5 transition-all duration-200 hover:-translate-y-0.5 hover:border-[#71A9DB] hover:shadow-sm"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#EEF5FC] text-[12px] font-bold text-[#1860C3]">
                                        {{ $siswaInitial }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-[13.5px] font-semibold text-gray-900 group-hover:text-[#1860C3]">
                                            {{ $attempt->user->name }}
                                        </p>
                                        <p class="truncate text-[11.5px] text-gray-500">
                                            {{ $attempt->ujian->kelas->nama }}
                                        </p>
                                    </div>
                                </div>

                                @if ($attempt->status === 'selesai')
                                    <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-[#ECFDF3] px-2 py-0.5 text-[11px] font-medium text-success">
                                        <span class="h-1.5 w-1.5 rounded-full bg-success"></span>
                                        {{ $attempt->is_published ? 'Terbit' : 'Selesai' }}
                                    </span>
                                @elseif ($attempt->status === 'berlangsung')
                                    <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-[#FFF6E8] px-2 py-0.5 text-[11px] font-medium text-[#B86E00]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#FFBF6B]"></span>
                                        Berlangsung
                                    </span>
                                @else
                                    <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-[#EEF5FC] px-2 py-0.5 text-[11px] font-medium text-[#1860C3]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#71A9DB]"></span>
                                        Perlu nilai
                                    </span>
                                @endif
                            </div>

                            <div class="mt-2.5 rounded-xl bg-[#F7F9FC] px-2.5 py-1.5">
                                <p class="truncate text-[12.5px] font-semibold text-navy-900">
                                    {{ $attempt->ujian->mataPelajaran->nama }}
                                </p>
                            </div>

                            <div class="mt-2.5 grid grid-cols-3 gap-1.5 text-center">
                                <div class="rounded-xl border border-[#E5ECF6] px-1.5 py-1.5">
                                    <p class="text-[10px] font-medium uppercase tracking-wide text-gray-400">PG</p>
                                    <p class="text-[13px] font-semibold tabular-nums text-gray-800">
                                        {{ $attempt->nilai_pg !== null ? number_format($attempt->nilai_pg, 1) : '—' }}
                                    </p>
                                </div>
                                <div class="rounded-xl border border-[#E5ECF6] px-1.5 py-1.5">
                                    <p class="text-[10px] font-medium uppercase tracking-wide text-gray-400">Essay</p>
                                    <p class="text-[13px] font-semibold tabular-nums text-gray-800">
                                        {{ $attempt->nilai_essay !== null ? number_format($attempt->nilai_essay, 1) : '—' }}
                                    </p>
                                </div>
                                <div class="rounded-xl border border-[#E5ECF6] bg-[#EEF5FC]/70 px-1.5 py-1.5">
                                    <p class="text-[10px] font-medium uppercase tracking-wide text-[#1860C3]">Akhir</p>
                                    <p class="text-[14px] font-bold tabular-nums text-[#1860C3]">
                                        {{ $attempt->nilai_akhir !== null ? number_format($attempt->nilai_akhir, 1) : '—' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-2.5 flex items-center justify-between border-t border-[#E5ECF6] pt-2 text-[11.5px]">
                            <span class="text-gray-400">
                                {{ $attempt->ujian->paket->nama ?? '' }}
                            </span>
                            <span class="font-semibold text-[#1860C3] transition-transform duration-150 group-hover:translate-x-0.5">
                                Detail →
                            </span>
                        </div>
                    </a>
                @empty
                    <div class="col-span-full rounded-2xl border border-[#E5ECF6] bg-white px-5 py-10 text-center text-[14px] text-gray-500">
                        Belum ada data hasil ujian.
                    </div>
                @endforelse
            </div>

            @if ($attempts && $attempts->hasPages())
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-[12.5px] text-gray-500">
                        Menampilkan {{ $attempts->firstItem() }}–{{ $attempts->lastItem() }} dari {{ $attempts->total() }} hasil
                    </p>
                    <div class="flex items-center gap-1.5">
                        @if ($attempts->onFirstPage())
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-300">‹</span>
                        @else
                            <a href="{{ $attempts->previousPageUrl() }}" @click.prevent="goPage($el.href)" class="flex h-8 w-8 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-600 transition hover:border-[#71A9DB] hover:text-[#1860C3]">‹</a>
                        @endif

                        @for ($p = 1; $p <= $attempts->lastPage(); $p++)
                            <a
                                href="{{ $attempts->url($p) }}"
                                @click.prevent="goPage($el.href)"
                                class="flex h-8 w-8 items-center justify-center rounded-xl text-[12.5px] font-semibold transition {{ $p === $attempts->currentPage() ? 'bg-[#1860C3] text-white' : 'border border-[#E5ECF6] bg-white text-gray-700 hover:border-[#71A9DB] hover:text-[#1860C3]' }}"
                            >
                                {{ $p }}
                            </a>
                        @endfor

                        @if ($attempts->hasMorePages())
                            <a href="{{ $attempts->nextPageUrl() }}" @click.prevent="goPage($el.href)" class="flex h-8 w-8 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-600 transition hover:border-[#71A9DB] hover:text-[#1860C3]">›</a>
                        @else
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-300">›</span>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endif
</x-admin-layout>
