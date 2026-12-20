<x-admin-layout>
    <x-slot:title>Siswa</x-slot:title>

    <div
        x-data="{ showAddModal: {{ $errors->any() ? 'true' : 'false' }} }"
    >
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-[22px] font-semibold text-navy-900 sm:text-[24px]">Daftar Siswa</h1>
            @if (auth()->user()->isAdmin())
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.siswa.template') }}"
                       class="inline-flex h-11 items-center gap-2 rounded-xl border border-[#C7DBF5] bg-white px-3 text-[13px] font-semibold text-[#1860C3] transition hover:bg-[#EEF5FC]">
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3v12m-5-5 5 5 5-5M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>
                        </svg>
                        Unduh template XLSX
                    </a>
                    <button
                        type="button"
                        @click="showAddModal = true"
                        class="ui-primary inline-flex h-11 items-center gap-2 rounded-xl bg-[#1860C3] px-4 text-[13px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-[#3D80CB] hover:shadow-sm"
                    >
                        + Tambah siswa
                    </button>
                </div>
            @endif
        </div>

        @php
            $modalKelasOpts = $kelasList->map(fn ($k) => ['value' => (string) $k->id, 'label' => ($k->paket?->nama ? $k->paket->nama . ' — ' : '') . $k->nama])->all();
        @endphp

        @if (session('registrationError'))
            <p role="alert" class="mb-4 rounded-xl bg-red-50 p-3 text-sm text-danger">{{ session('registrationError') }}</p>
        @endif
        @if ($errors->approval->any())
            <p role="alert" class="mb-4 rounded-xl bg-red-50 p-3 text-sm text-danger">{{ $errors->approval->first() }}</p>
        @endif
        <nav class="student-section-nav" aria-label="Bagian daftar siswa">
            @foreach (['siswa' => ['Siswa', 'siswa'], 'paket' => ['Paket & kelas', 'paket'], 'persetujuan' => ['Perlu diperiksa', 'clock']] as $key => [$label, $icon])
                @continue($key === 'persetujuan' && ! auth()->user()->isAdmin())
                <a href="{{ route('admin.siswa.index', ['bagian' => $key]) }}"
                   class="student-section-tab {{ $section === $key ? 'is-active' : '' }}"
                   @if ($section === $key) aria-current="page" @endif>
                    <x-admin-icon :name="$icon" class="h-5 w-5"/>
                    <span>{{ $label }}</span>
                    @if ($key === 'persetujuan' && $approvalCount)
                        <span class="student-tab-count">{{ $approvalCount }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        @if ($section === 'persetujuan' && ! $approvalCount && ! $dismissedActivationCount)
            <div class="student-empty mb-4">Tidak ada pendaftaran atau aktivasi yang perlu diperiksa.</div>
        @endif
        @if ($awaitingActivation !== null)
            @if ($showDismissedActivations || $dismissedActivationCount)
                <div class="mb-3 flex justify-end">
                    <a href="{{ $showDismissedActivations ? route('admin.siswa.index', ['bagian' => 'persetujuan']) : route('admin.siswa.index', ['bagian' => 'persetujuan', 'aktivasi_dihapus' => 1]) }}" class="student-detail-button">
                        {{ $showDismissedActivations ? 'Kembali ke daftar' : 'Lihat entri dihapus ('.$dismissedActivationCount.')' }}
                    </a>
                </div>
            @endif
            @if ($awaitingActivation->total())
                <details class="student-queue mb-4" @if ($showDismissedActivations) open @endif>
                    <summary>
                        <span class="student-queue-icon"><x-admin-icon name="lock"/></span>
                        <span class="student-row-name">
                            <strong>{{ $showDismissedActivations ? 'Aktivasi dihapus' : 'Menunggu pembuatan PIN' }}</strong>
                            <span>{{ $showDismissedActivations ? 'Entri dapat dikembalikan' : 'Siswa sudah disetujui dan belum mengaktifkan PIN' }}</span>
                        </span>
                        <span class="student-count">{{ $awaitingActivation->total() }}</span>
                        <span class="student-queue-toggle"><span class="when-closed">Lihat daftar</span><span class="when-open">Tutup</span> <x-admin-icon name="down" class="h-4 w-4"/></span>
                    </summary>
                    <div id="activation-list" data-paged-list class="student-queue-body">
                        @unless ($showDismissedActivations)
                            <div class="flex justify-end">
                                <x-confirm-action :action="route('admin.siswa.activation.clear')" title="Kosongkan daftar aktivasi?"
                                    description="Entri dapat dikembalikan. Akun dan riwayat siswa tetap tersimpan." label="Kosongkan daftar" confirm-label="Ya, kosongkan"/>
                            </div>
                        @endunless
                        @foreach ($awaitingActivation as $entry)
                            <x-activation-entry :entry="$entry" :dismissed="$showDismissedActivations"/>
                        @endforeach
                        <x-admin-pagination :pages="$awaitingActivation"/>
                    </div>
                </details>
            @endif
        @endif

        @if ($pending && $pending->total())
            <details id="registrations" data-paged-list class="student-queue mb-4">
                <summary>
                    <span class="student-queue-icon"><x-admin-icon name="clock"/></span>
                    <span class="student-row-name">
                        <strong>Menunggu persetujuan</strong>
                        <span>Periksa formulir pendaftaran siswa</span>
                    </span>
                    <span class="student-count">{{ $pending->total() }}</span>
                    <span class="student-queue-toggle"><span class="when-closed">Lihat daftar</span><span class="when-open">Tutup</span> <x-admin-icon name="down" class="h-4 w-4"/></span>
                </summary>
                <div class="student-queue-body">
                    @foreach ($pending as $entry)
                        <x-pending-student-entry :entry="$entry"/>
                    @endforeach
                    <x-admin-pagination :pages="$pending"/>
                </div>
            </details>
        @endif

        @if ($section !== 'persetujuan')
        {{-- Breadcrumb + Cari siswa --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E5ECF6] bg-white px-4 py-2.5">
            <nav class="flex flex-wrap items-center gap-1.5 text-[13px]" aria-label="Breadcrumb">
                <a
                    href="{{ route('admin.siswa.index', ['bagian' => $section]) }}"
                    class="rounded-lg px-2 py-1 font-medium transition {{ $stage === 'paket' ? 'bg-[#EEF5FC] font-semibold text-[#1860C3]' : 'text-gray-500 hover:bg-[#F7F9FC] hover:text-[#1860C3]' }}"
                >
                    {{ $section === 'paket' ? 'Semua paket' : 'Semua siswa' }}
                </a>

                @if ($selectedPaket)
                    <span class="text-gray-300">›</span>
                    <a
                        href="{{ route('admin.siswa.index', ['bagian' => $section, 'paket_id' => $selectedPaket->id]) }}"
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

            </nav>

            <form method="GET" action="{{ route('admin.siswa.index') }}" data-student-search class="flex w-full items-center gap-2 sm:w-auto">
                <input type="hidden" name="bagian" value="{{ $section }}">
                @if ($filters['paket_id'])
                    <input type="hidden" name="paket_id" value="{{ $filters['paket_id'] }}">
                @endif
                @if ($filters['kelas_id'])
                    <input type="hidden" name="kelas_id" value="{{ $filters['kelas_id'] }}">
                @endif
                <input
                    id="q"
                    type="search"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari nama siswa..."
                    aria-label="Cari nama siswa"
                    class="h-[38px] w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-3 text-[13px] text-gray-900 placeholder:text-gray-400 transition focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30 sm:w-52"
                >
                <button type="button" data-clear-student-search @if ($filters['q'] === '') hidden @endif
                        class="h-[38px] shrink-0 rounded-xl border border-[#E5ECF6] px-3 text-[12.5px] font-medium text-gray-500 transition hover:bg-[#F7F9FC]">
                    Hapus pencarian
                </button>
                <span data-student-search-status role="status" class="sr-only"></span>
            </form>
        </div>

        <div id="student-search-results">
        @if ($section === 'paket' && $stage === 'paket')
            {{-- Tahap 1: Card Paket A / B / C --}}
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                @foreach ($paketList as $paket)
                    @php
                        $totalSiswa = (int) ($paketSiswaCounts->get($paket->id) ?? 0);
                    @endphp
                    <a
                        href="{{ route('admin.siswa.index', ['bagian' => 'paket', 'paket_id' => $paket->id]) }}"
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
                                <span class="font-semibold text-gray-800">{{ $totalSiswa }}</span> siswa terdaftar
                            </p>
                        </div>

                        <div class="mt-4 flex items-center justify-between border-t border-[#E5ECF6] pt-3 text-[12.5px] font-semibold text-[#1860C3]">
                            <span>Lihat kelas</span>
                            <span class="transition-transform duration-150 group-hover:translate-x-1">→</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @elseif ($section === 'paket' && $stage === 'kelas')
            {{-- Tahap 2: Card Kelas --}}
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($kelasInPaket as $kelas)
                    @php
                        $totalSiswa = (int) ($kelasSiswaCounts->get($kelas->id) ?? 0);
                    @endphp
                    <a
                        href="{{ route('admin.siswa.index', ['bagian' => 'paket', 'paket_id' => $selectedPaket->id, 'kelas_id' => $kelas->id]) }}"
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
                                    {{ $totalSiswa }} siswa
                                </span>
                            </div>
                        </div>

                        <div class="mt-3 flex items-center justify-between border-t border-[#E5ECF6] pt-2.5 text-[12px] font-semibold text-[#1860C3]">
                            <span>Lihat daftar siswa</span>
                            <span class="transition-transform duration-150 group-hover:translate-x-1">→</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        @if ($section === 'siswa' || $stage === 'siswa')
        <section id="student-list" data-paged-list aria-live="polite" class="mt-5">
            <div class="student-list-heading">
                <div>
                    <h2>Kartu siswa</h2>
                    <p>Daftar siswa dan informasi kelas</p>
                </div>
                <span class="student-count">{{ $siswaList->total() }} siswa</span>
            </div>
            @if (auth()->user()->isAdmin() && $siswaList->isNotEmpty())
                <div class="student-bulk-toolbar" data-student-bulk>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" data-select-all class="student-select-checkbox"> Pilih halaman ini
                    </label>
                    <span data-selection-count aria-live="polite">0 dipilih</span>
                    <button type="button" data-open-bulk disabled class="student-bulk-button">Hapus terpilih</button>
                    <dialog data-bulk-dialog class="student-detail-dialog" aria-label="Konfirmasi hapus siswa">
                        <h2 class="text-lg font-bold">Hapus siswa terpilih?</h2>
                        <p class="mt-2 text-sm text-slate-600"><span data-confirm-count></span> siswa beserta riwayat materi dan ujian akan dihapus permanen.</p>
                        <div class="mt-5 flex justify-end gap-2">
                            <button type="button" data-close-bulk class="student-detail-button">Batal</button>
                            <form id="student-bulk-delete" method="POST" action="{{ route('admin.siswa.destroyMany') }}">
                                @csrf
                                @method('DELETE')
                                <button class="student-bulk-button">Ya, hapus permanen</button>
                            </form>
                        </div>
                    </dialog>
                </div>
            @endif
            <div class="student-id-grid">
                @forelse ($siswaList as $siswa)
                    <x-student-id-card :student="$siswa"/>
                @empty
                    <p class="student-empty">Belum ada data siswa.</p>
                @endforelse
            </div>
            @if ($siswaList->hasPages())
                <div class="mt-3"><x-admin-pagination :pages="$siswaList"/></div>
            @endif
        </section>
        @endif
        @endif
        </div>

        @if (auth()->user()->isAdmin())
        {{-- Modal tambah siswa --}}
        <div
            x-show="showAddModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-navy-900/40 p-4"
            @click.self="showAddModal = false"
        >
            <div class="w-full max-w-[400px] rounded-lg bg-white p-6">
                <h2 class="mb-4 text-[18px] font-semibold text-navy-900">Tambah siswa</h2>

                <form method="POST" action="{{ route('admin.siswa.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="add_name" class="mb-1.5 block text-[13px] font-medium text-gray-900">Nama lengkap</label>
                        <input
                            id="add_name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            class="h-[44px] w-full rounded border {{ $errors->has('name') ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                        >
                        @error('name')
                            <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="add_kelas_id" class="mb-1.5 block text-[13px] font-medium text-gray-900">Kelas</label>
                        <x-custom-select
                            name="kelas_id"
                            id="add_kelas_id"
                            placeholder="Pilih kelas"
                            :options="$modalKelasOpts"
                            :value="old('kelas_id', '')"
                            :has-error="$errors->has('kelas_id')"
                        />
                        @error('kelas_id')
                            <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button
                            type="button"
                            @click="showAddModal = false"
                            class="h-[44px] rounded border border-gray-200 bg-white px-4 text-[14px] font-medium text-navy-900 transition duration-150 hover:bg-gray-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="h-[44px] rounded bg-navy-900 px-5 text-[14px] font-medium text-white transition duration-150 hover:bg-navy-800"
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    </div>
</x-admin-layout>
