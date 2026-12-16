<x-admin-layout>
    <x-slot:title>Ujian &amp; Soal</x-slot:title>

    @php
        $paketOpts = collect([['value' => '', 'label' => 'Semua paket']])
            ->merge($paketList->map(fn ($p) => ['value' => (string) $p->id, 'label' => $p->nama]))->all();
        $kelasOpts = collect([['value' => '', 'label' => 'Semua kelas']])
            ->merge($kelasList->map(fn ($k) => ['value' => (string) $k->id, 'label' => $k->nama]))->all();
        $mapelOpts = collect([['value' => '', 'label' => 'Semua mapel']])
            ->merge($mapelList->map(fn ($m) => ['value' => (string) $m->id, 'label' => $m->nama]))->all();
    @endphp

    <div x-data="{ search: '' }">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-[22px] font-semibold text-navy-900 sm:text-[24px]">Ujian &amp; Soal</h1>
            @if ($ujianList->isNotEmpty())
                <button
                    type="submit"
                    form="form-urutan"
                    class="inline-flex h-[42px] items-center gap-2 rounded-full bg-[#1860C3] px-5 text-[13px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-[#3D80CB] hover:shadow-sm"
                >
                    Simpan urutan
                </button>
            @endif
        </div>

        {{-- Filter bar --}}
        <form method="GET" action="{{ route('admin.ujian.index') }}" class="mb-5 rounded-2xl border border-[#E5ECF6] bg-white p-4">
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

                <div class="lg:col-span-4">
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

                <div class="sm:col-span-2 lg:col-span-4">
                    <label for="quick_search" class="mb-1.5 block text-[12px] font-medium text-gray-600">Cari cepat</label>
                    <input
                        id="quick_search"
                        type="text"
                        x-model="search"
                        placeholder="Ketik nama mapel atau kelas..."
                        class="h-[44px] w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-3.5 text-[14px] text-gray-900 placeholder:text-gray-400 transition duration-150 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                    >
                </div>
            </div>
        </form>

        <div
            id="ujian-table-wrap"
            x-data="{
                loadingPage: false,
                async goPage(url) {
                    if (!url || this.loadingPage) return;
                    this.loadingPage = true;
                    try {
                        const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                        const html = await res.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const nextWrap = doc.getElementById('ujian-table-wrap');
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
            <form id="form-urutan" method="POST" action="{{ route('admin.ujian.urutan') }}">
                @csrf
                @method('PATCH')

                <div class="overflow-x-auto rounded-2xl border border-[#E5ECF6] bg-white">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-[#E5ECF6] bg-[#F7F9FC] text-[12px] font-semibold uppercase tracking-wide text-gray-500">
                                <th class="w-24 px-5 py-3.5">Urutan</th>
                                <th class="px-4 py-3.5">Ujian</th>
                                <th class="px-4 py-3.5">Komposisi soal</th>
                                <th class="px-4 py-3.5 text-right">Durasi</th>
                                <th class="px-4 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5ECF6] text-[14px]">
                            @forelse ($ujianList as $ujian)
                                @php
                                    $haystack = strtolower($ujian->paket->nama . ' ' . $ujian->kelas->nama . ' ' . $ujian->mataPelajaran->nama);
                                @endphp
                                <tr
                                    x-show="!search || {{ json_encode($haystack) }}.includes(search.toLowerCase())"
                                    class="h-[60px] transition duration-150 hover:bg-[#F7F9FC]"
                                >
                                    <td class="px-5 py-3">
                                        <input
                                            type="number"
                                            name="urutan[{{ $ujian->id }}]"
                                            value="{{ $ujian->urutan }}"
                                            min="1"
                                            class="h-9 w-16 rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-2 text-center text-[14px] font-medium tabular-nums text-gray-900 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                                        >
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-gray-900">{{ $ujian->mataPelajaran->nama }}</div>
                                        <div class="text-[12px] text-gray-500">{{ $ujian->paket->nama }} · {{ $ujian->kelas->nama }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center gap-1.5 text-[12px] font-medium tabular-nums">
                                            <span class="rounded-full bg-[#EEF5FC] px-2.5 py-0.5 text-[#1860C3]">{{ $ujian->pg_count }} PG</span>
                                            @if ($ujian->essay_count > 0)
                                                <span class="rounded-full bg-[#FFF6E8] px-2.5 py-0.5 text-[#9A5300]">{{ $ujian->essay_count }} Essay</span>
                                            @endif
                                            @if (($ujian->video_count ?? 0) > 0)
                                                <span class="rounded-full bg-[#FFF1E6] px-2.5 py-0.5 text-[#9A4200]">{{ $ujian->video_count }} Video</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums text-gray-600">{{ $ujian->durasi_menit }} mnt</td>
                                    <td class="px-4 py-3">
                                        @if ($ujian->is_active)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#ECFDF3] px-2.5 py-1 text-[12px] font-medium text-success">
                                                <span class="h-1.5 w-1.5 rounded-full bg-success"></span>
                                                Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-[12px] font-medium text-gray-500">
                                                <span class="h-1.5 w-1.5 rounded-full bg-gray-400"></span>
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <a
                                            href="{{ route('admin.ujian.show', $ujian) }}"
                                            class="inline-flex items-center gap-1 rounded-full bg-[#EEF5FC] px-3.5 py-1.5 text-[12px] font-semibold text-[#1860C3] transition hover:bg-[#1860C3] hover:text-white"
                                        >
                                            Lihat soal →
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-12 text-center text-[14px] text-gray-500">
                                        Belum ada data ujian.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>

            @if ($ujianList->hasPages())
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-[13px] text-gray-500">
                        Menampilkan {{ $ujianList->firstItem() }}–{{ $ujianList->lastItem() }} dari {{ $ujianList->total() }} ujian
                    </p>
                    <div class="flex items-center gap-1.5">
                        @if ($ujianList->onFirstPage())
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-300">‹</span>
                        @else
                            <a href="{{ $ujianList->previousPageUrl() }}" @click.prevent="goPage($el.href)" class="flex h-9 w-9 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-600 transition hover:border-[#71A9DB] hover:text-[#1860C3]">‹</a>
                        @endif

                        @for ($p = 1; $p <= $ujianList->lastPage(); $p++)
                            <a
                                href="{{ $ujianList->url($p) }}"
                                @click.prevent="goPage($el.href)"
                                class="flex h-9 w-9 items-center justify-center rounded-xl text-[13px] font-semibold transition {{ $p === $ujianList->currentPage() ? 'bg-[#1860C3] text-white' : 'border border-[#E5ECF6] bg-white text-gray-700 hover:border-[#71A9DB] hover:text-[#1860C3]' }}"
                            >
                                {{ $p }}
                            </a>
                        @endfor

                        @if ($ujianList->hasMorePages())
                            <a href="{{ $ujianList->nextPageUrl() }}" @click.prevent="goPage($el.href)" class="flex h-9 w-9 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-600 transition hover:border-[#71A9DB] hover:text-[#1860C3]">›</a>
                        @else
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl border border-[#E5ECF6] bg-white text-gray-300">›</span>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-admin-layout>
