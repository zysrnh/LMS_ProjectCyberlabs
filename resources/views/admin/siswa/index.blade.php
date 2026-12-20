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
                        class="inline-flex h-11 items-center gap-2 rounded-xl bg-[#1860C3] px-4 text-[13px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-[#3D80CB] hover:shadow-sm"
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
        @if ($awaitingActivation?->total())
            <section class="mb-5 rounded-2xl border border-blue-100 bg-white p-5">
                <h2 class="mb-3 text-base font-semibold text-navy-900">Sudah disetujui, belum membuat PIN ({{ $awaitingActivation->total() }})</h2>
                @foreach ($awaitingActivation as $entry)
                    @php $recipient = $entry->notificationEmail(); @endphp
                    <form class="flex flex-wrap items-center gap-3 border-t border-slate-100 py-3 text-sm" method="POST"
                          action="{{ route($recipient ? 'admin.siswa.resend' : 'admin.siswa.email', $entry) }}">
                        @csrf
                        <div class="min-w-0 flex-auto">
                            @if ($entry->activation_requested_at)
                                <span class="mb-1 flex w-fit items-center gap-1.5 rounded-lg bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-900">
                                    <x-admin-icon name="clock" class="h-4 w-4"/>
                                    Minta kode baru · {{ $entry->activation_requested_at->timezone('Asia/Jakarta')->format('d/m H.i') }} WIB
                                </span>
                            @endif
                            <strong>{{ $entry->name }}</strong>
                            <p class="break-all text-slate-600">{{ $recipient ?: 'Lengkapi email untuk aktivasi.' }}</p>
                        </div>
                        @unless ($recipient)
                            <input type="email" name="notification_email" required maxlength="255" aria-label="Email siswa atau wali" placeholder="Email siswa atau wali" class="w-full rounded-xl border-blue-100 text-sm sm:w-auto">
                        @endunless
                        <button class="rounded-xl bg-[#1860C3] px-4 py-3 font-semibold text-white transition hover:bg-blue-800 motion-safe:active:scale-95">
                            {{ $recipient ? 'Kirim ulang kode' : 'Kirim kode aktivasi' }}
                        </button>
                    </form>
                @endforeach
                <x-admin-pagination :pages="$awaitingActivation"/>
            </section>
        @endif

        @if ($pending && $pending->total())
            <section id="registrations" data-paged-list aria-live="polite" class="mb-5 rounded-2xl border border-[#E5ECF6] bg-white p-5 text-sm text-navy-900">
                <h2 class="flex items-center gap-2.5 pb-4 text-base font-semibold">
                    <x-admin-icon name="clock" class="text-amber-600"/>
                    Menunggu persetujuan
                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-sm text-amber-900">{{ $pending->total() }}</span>
                </h2>
                @foreach ($pending as $entry)
                    @php
                        $profile = $entry->profile;
                        $recipient = $entry->notificationEmail();
                    @endphp
                    <form class="approval-row" method="POST" action="{{ route('admin.siswa.approve', $entry) }}"
                          x-data="{ expanded: false, saving: false }" @submit="saving = true">
                        @csrf
                        <div class="approval-main">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-blue-50 text-lg font-semibold text-blue-700" aria-hidden="true">{{ mb_strtoupper(mb_substr($entry->name, 0, 1)) }}</span>
                                <div class="min-w-0 break-words">
                                    <h3 class="text-base font-semibold">{{ $entry->name }}</h3>
                                    <p class="text-[13px] text-slate-600">{{ $entry->kelas->paket?->nama }} · {{ $entry->kelas->nama }}</p>
                                </div>
                            </div>
                            <div class="min-w-0">
                                @if ($recipient)
                                    <p class="text-xs text-slate-500">{{ $entry->email_verified_at ? 'Email terverifikasi' : 'Email notifikasi' }}</p>
                                    <p class="break-all">{{ $recipient }}</p>
                                @else
                                    <label class="block text-xs font-medium text-slate-600">Email untuk aktivasi
                                        <input type="email" name="notification_email" required maxlength="255" placeholder="Email siswa atau wali"
                                               class="mt-1 block h-10 w-full rounded-xl border-slate-200 bg-slate-50 text-sm font-normal focus:border-blue-500">
                                    </label>
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" class="approval-detail" @click="expanded = !expanded" :aria-expanded="expanded"
                                        aria-controls="registration-{{ $entry->id }}" aria-label="Detail {{ $entry->name }}">
                                    <span x-text="expanded ? 'Tutup' : 'Detail'">Detail</span>
                                    <x-admin-icon name="down" class="h-4 w-4 motion-safe:transition-transform" ::class="{ 'rotate-180': expanded }"/>
                                </button>
                                <button type="submit" class="staff-save" :disabled="saving" aria-label="Setujui pendaftaran {{ $entry->name }}">
                                    <x-admin-icon name="checked" class="h-[18px] w-[18px]"/>
                                    <span x-text="saving ? 'Menyimpan…' : 'Setujui'">Setujui</span>
                                </button>
                            </div>
                        </div>
                        <div id="registration-{{ $entry->id }}" class="approval-info" :class="{ 'is-open': expanded }" :aria-hidden="!expanded">
                            <div class="min-h-0 overflow-hidden">
                                <dl class="mt-4 grid gap-4 break-words rounded-xl bg-slate-50 p-4 sm:grid-cols-3">
                                    <div><dt>WhatsApp</dt><dd>{{ $profile['phone'] }}</dd></div>
                                    <div><dt>Tanggal lahir</dt><dd>{{ \Carbon\CarbonImmutable::parse($profile['birth_date'])->locale('id')->translatedFormat('j F Y') }}</dd></div>
                                    <div><dt>Jenis kelamin</dt><dd>{{ $profile['gender'] }}</dd></div>
                                    <div class="sm:col-span-3"><dt>Alamat</dt><dd>{{ $profile['address'] }}</dd></div>
                                </dl>
                            </div>
                        </div>
                    </form>
                @endforeach
                <x-admin-pagination :pages="$pending"/>
            </section>
        @endif

        {{-- Breadcrumb + Cari siswa --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E5ECF6] bg-white px-4 py-2.5">
            <nav class="flex flex-wrap items-center gap-1.5 text-[13px]" aria-label="Breadcrumb">
                <a
                    href="{{ route('admin.siswa.index') }}"
                    class="rounded-lg px-2 py-1 font-medium transition {{ $stage === 'paket' ? 'bg-[#EEF5FC] font-semibold text-[#1860C3]' : 'text-gray-500 hover:bg-[#F7F9FC] hover:text-[#1860C3]' }}"
                >
                    Semua Paket
                </a>

                @if ($selectedPaket)
                    <span class="text-gray-300">›</span>
                    <a
                        href="{{ route('admin.siswa.index', ['paket_id' => $selectedPaket->id]) }}"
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

            <form method="GET" action="{{ route('admin.siswa.index') }}" class="flex w-full items-center gap-2 sm:w-auto">
                @if ($filters['paket_id'])
                    <input type="hidden" name="paket_id" value="{{ $filters['paket_id'] }}">
                @endif
                @if ($filters['kelas_id'])
                    <input type="hidden" name="kelas_id" value="{{ $filters['kelas_id'] }}">
                @endif
                <input
                    id="q"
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
                        href="{{ route('admin.siswa.index', array_filter(['paket_id' => $filters['paket_id'], 'kelas_id' => $filters['kelas_id']])) }}"
                        class="flex h-[38px] shrink-0 items-center rounded-xl border border-[#E5ECF6] px-3 text-[12.5px] font-medium text-gray-500 transition hover:bg-[#F7F9FC]"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>

        @if ($stage === 'paket')
            {{-- Tahap 1: Card Paket A / B / C --}}
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                @foreach ($paketList as $paket)
                    @php
                        $totalSiswa = (int) ($paketSiswaCounts->get($paket->id) ?? 0);
                    @endphp
                    <a
                        href="{{ route('admin.siswa.index', ['paket_id' => $paket->id]) }}"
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
        @elseif ($stage === 'kelas')
            {{-- Tahap 2: Card Kelas --}}
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($kelasInPaket as $kelas)
                    @php
                        $totalSiswa = (int) ($kelasSiswaCounts->get($kelas->id) ?? 0);
                    @endphp
                    <a
                        href="{{ route('admin.siswa.index', ['paket_id' => $selectedPaket->id, 'kelas_id' => $kelas->id]) }}"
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

        {{-- Tabel Daftar Siswa (selalu tampil di bawah card Paket/Kelas atau saat filter kelas/pencarian) --}}
        <div id="student-list" data-paged-list aria-live="polite">
            <div class="{{ $stage !== 'siswa' ? 'mt-4' : '' }} overflow-x-auto rounded-2xl border border-[#E5ECF6] bg-white">
                <table class="w-full min-w-[520px] table-fixed border-collapse text-left">
                    <thead>
                        <tr class="border-b border-[#E5ECF6] bg-[#F7F9FC] text-[12px] font-semibold uppercase tracking-wide text-gray-500">
                            <th class="w-[35%] px-5 py-2.5">Nama</th>
                            <th class="px-4 py-2.5">Paket</th>
                            <th class="px-4 py-2.5">Kelas</th>
                            <th class="w-[25%] px-5 py-2.5 text-right">Ujian dikerjakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5ECF6] text-[13.5px]">
                        @forelse ($siswaList as $siswa)
                            <tr class="h-[46px] transition duration-150 hover:bg-[#F7F9FC]">
                                <td class="break-words px-5 py-2 font-medium text-gray-900">{{ $siswa->name }}</td>
                                <td class="px-4 py-2 text-gray-700">{{ $siswa->kelas?->paket?->nama ?? '—' }}</td>
                                <td class="px-4 py-2 text-gray-700">{{ $siswa->kelas?->nama ?? '—' }}</td>
                                <td class="px-5 py-2 text-right tabular-nums">
                                    <span class="inline-flex rounded-full bg-[#EEF5FC] px-2.5 py-0.5 text-[12px] font-semibold text-[#1860C3]">
                                        {{ $siswa->attempts_count }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-[14px] text-gray-500">
                                    Belum ada data siswa.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($siswaList->hasPages())
                <div class="mt-3">
                    <x-admin-pagination :pages="$siswaList"/>
                </div>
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
