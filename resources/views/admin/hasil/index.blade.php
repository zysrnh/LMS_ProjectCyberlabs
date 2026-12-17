<x-admin-layout>
    <x-slot:title>Hasil ujian</x-slot:title>

    @php
        $paketOpts = collect([['value' => '', 'label' => 'Semua paket']])
            ->merge($paketList->map(fn ($p) => ['value' => (string) $p->id, 'label' => $p->nama]))->all();
        $kelasOpts = collect([['value' => '', 'label' => 'Semua kelas']])
            ->merge($kelasList->map(fn ($k) => ['value' => (string) $k->id, 'label' => $k->nama]))->all();
        $mapelOpts = collect([['value' => '', 'label' => 'Semua mapel']])
            ->merge($mapelList->map(fn ($m) => ['value' => (string) $m->id, 'label' => $m->nama]))->all();
    @endphp

    <div class="mb-3.5 flex shrink-0 flex-wrap items-center justify-between gap-3">
        <h1 class="text-[22px] font-semibold text-navy-900 sm:text-[24px]">Hasil ujian</h1>

        <form method="POST" action="{{ route('admin.hasil.publishAll') }}">
            @csrf
            <input type="hidden" name="paket_id" value="{{ $filters['paket_id'] }}">
            <input type="hidden" name="kelas_id" value="{{ $filters['kelas_id'] }}">
            <input type="hidden" name="mata_pelajaran_id" value="{{ $filters['mata_pelajaran_id'] }}">
            <button
                type="submit"
                class="inline-flex h-[42px] items-center gap-2 rounded-full bg-[#1860C3] px-5 text-[13px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-[#3D80CB] hover:shadow-sm"
            >
                ✓ ACC tampilkan semua nilai selesai
            </button>
        </form>
    </div>

    {{-- Filter bar --}}
    <form method="GET" action="{{ route('admin.hasil.index') }}" class="mb-3.5 shrink-0 rounded-2xl border border-[#E5ECF6] bg-white p-3.5">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-2">
                <label for="paket_id" class="mb-1.5 block text-[12px] font-medium text-gray-600">Paket</label>
                <x-custom-select
                    name="paket_id"
                    id="paket_id"
                    placeholder="Semua paket"
                    :options="$paketOpts"
                    :value="$filters['paket_id'] ?? ''"
                    @custom-select-changed="const f = $el.closest('form'); f.kelas_id.value=''; f.mata_pelajaran_id.value=''; f.submit();"
                />
            </div>

            <div class="lg:col-span-2">
                <label for="kelas_id" class="mb-1.5 block text-[12px] font-medium text-gray-600">Kelas</label>
                <x-custom-select
                    name="kelas_id"
                    id="kelas_id"
                    placeholder="Semua kelas"
                    :options="$kelasOpts"
                    :value="$filters['kelas_id'] ?? ''"
                    @custom-select-changed="const f = $el.closest('form'); f.mata_pelajaran_id.value=''; f.submit();"
                />
            </div>

            <div class="lg:col-span-3">
                <label for="mata_pelajaran_id" class="mb-1.5 block text-[12px] font-medium text-gray-600">Mata pelajaran</label>
                <x-custom-select
                    name="mata_pelajaran_id"
                    id="mata_pelajaran_id"
                    placeholder="Semua mapel"
                    :options="$mapelOpts"
                    :value="$filters['mata_pelajaran_id'] ?? ''"
                    @custom-select-changed="$el.closest('form').submit();"
                />
            </div>

            <div class="sm:col-span-2 lg:col-span-5">
                <label for="q" class="mb-1.5 block text-[12px] font-medium text-gray-600">Cari siswa</label>
                <div class="flex gap-2">
                    <input
                        id="q"
                        type="text"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Cari nama siswa..."
                        class="h-[44px] w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-3.5 text-[14px] text-gray-900 placeholder:text-gray-400 transition duration-150 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                    >
                    <button
                        type="submit"
                        class="h-[44px] shrink-0 rounded-xl bg-[#EEF5FC] px-4 text-[13px] font-semibold text-[#1860C3] transition hover:bg-[#1860C3] hover:text-white"
                    >
                        Cari
                    </button>
                </div>
            </div>
        </div>
    </form>

    {{-- Tabel hasil + pagination smooth AJAX --}}
    <div
        id="hasil-table-wrap"
        x-data="{
            loadingPage: false,
            async goPage(url) {
                if (!url || this.loadingPage) return;
                this.loadingPage = true;
                try {
                    const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    const html = await res.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextWrap = doc.getElementById('hasil-table-wrap');
                    if (nextWrap) {
                        this.$el.innerHTML = nextWrap.innerHTML;
                        window.history.pushState({}, '', url);
                        this.$el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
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

    @if ($attempts->hasPages())
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-[13px] text-gray-500">
                Menampilkan {{ $attempts->firstItem() }}–{{ $attempts->lastItem() }} dari {{ $attempts->total() }} hasil
            </p>
            <div class="flex items-center gap-1.5">
                @if ($attempts->onFirstPage())
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-300">‹</span>
                @else
                    <a href="{{ $attempts->previousPageUrl() }}" @click.prevent="goPage($el.href)" class="flex h-9 w-9 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-600 transition hover:border-[#71A9DB] hover:text-[#1860C3]">‹</a>
                @endif

                @for ($p = 1; $p <= $attempts->lastPage(); $p++)
                    <a
                        href="{{ $attempts->url($p) }}"
                        @click.prevent="goPage($el.href)"
                        class="flex h-9 w-9 items-center justify-center rounded-xl text-[13px] font-semibold transition {{ $p === $attempts->currentPage() ? 'bg-[#1860C3] text-white' : 'border border-[#E5ECF6] bg-white text-gray-700 hover:border-[#71A9DB] hover:text-[#1860C3]' }}"
                    >
                        {{ $p }}
                    </a>
                @endfor

                @if ($attempts->hasMorePages())
                    <a href="{{ $attempts->nextPageUrl() }}" @click.prevent="goPage($el.href)" class="flex h-9 w-9 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-600 transition hover:border-[#71A9DB] hover:text-[#1860C3]">›</a>
                @else
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-300">›</span>
                @endif
            </div>
        </div>
    @endif
    </div>
</x-admin-layout>
