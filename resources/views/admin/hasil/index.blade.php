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

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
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
    <form method="GET" action="{{ route('admin.hasil.index') }}" class="mb-5 rounded-2xl border border-[#E5ECF6] bg-white p-4">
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
        class="transition-opacity duration-200"
    >
        <div class="overflow-x-auto rounded-2xl border border-[#E5ECF6] bg-white">
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-[#E5ECF6] bg-[#F7F9FC] text-[12px] font-semibold uppercase tracking-wide text-gray-500">
                    <th class="px-5 py-3.5">Siswa</th>
                    <th class="px-4 py-3.5">Ujian</th>
                    <th class="px-4 py-3.5 text-right">PG / Essay</th>
                    <th class="px-4 py-3.5 text-right">Nilai akhir</th>
                    <th class="px-4 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E5ECF6] text-[14px]">
                @forelse ($attempts as $attempt)
                    <tr class="h-[58px] transition duration-150 hover:bg-[#F7F9FC]">
                        <td class="px-5 py-3 font-medium text-gray-900">
                            {{ $attempt->user->name }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $attempt->ujian->mataPelajaran->nama }}</div>
                            <div class="text-[12px] text-gray-500">{{ $attempt->ujian->kelas->nama }}</div>
                        </td>
                        <td class="px-4 py-3 text-right text-[13px] tabular-nums text-gray-600">
                            <span>{{ $attempt->nilai_pg !== null ? number_format($attempt->nilai_pg, 1) : '—' }}</span>
                            <span class="mx-1 text-gray-300">/</span>
                            <span>{{ $attempt->nilai_essay !== null ? number_format($attempt->nilai_essay, 1) : '—' }}</span>
                        </td>
                        <td class="px-4 py-3 text-right font-semibold tabular-nums text-navy-900">
                            {{ $attempt->nilai_akhir !== null ? number_format($attempt->nilai_akhir, 1) : '—' }}
                        </td>
                        <td class="px-4 py-3">
                            @if ($attempt->status === 'selesai')
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#ECFDF3] px-2.5 py-1 text-[12px] font-medium text-success">
                                    <span class="h-1.5 w-1.5 rounded-full bg-success"></span>
                                    {{ $attempt->is_published ? 'Selesai · Terbit' : 'Selesai' }}
                                </span>
                            @elseif ($attempt->status === 'berlangsung')
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFF6E8] px-2.5 py-1 text-[12px] font-medium text-[#B86E00]">
                                    <span class="h-1.5 w-1.5 rounded-full bg-[#FFBF6B]"></span>
                                    Berlangsung
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#EEF5FC] px-2.5 py-1 text-[12px] font-medium text-[#1860C3]">
                                    <span class="h-1.5 w-1.5 rounded-full bg-[#71A9DB]"></span>
                                    Menunggu penilaian
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right">
                            <a
                                href="{{ route('admin.hasil.show', $attempt) }}"
                                class="inline-flex items-center gap-1 rounded-full bg-[#EEF5FC] px-3.5 py-1 text-[12px] font-semibold text-[#1860C3] transition hover:bg-[#1860C3] hover:text-white"
                            >
                                Detail →
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-[14px] text-gray-500">
                            Belum ada data hasil ujian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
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
