<x-admin-layout>
    <x-slot:title>{{ $ujian->mataPelajaran->nama }} — {{ $ujian->kelas->nama }}</x-slot:title>

    @php
        $pgCount = $ujian->soal->where('tipe', 'pg')->count();
        $essayCount = $ujian->soal->where('tipe', 'essay')->count();
        $videoCount = $ujian->soal->where('tipe', 'video')->count();
    @endphp

    <div x-data="{ tipeFilter: 'all', search: '' }">
        {{-- Bar navigasi antar mapel --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ route('admin.ujian.index', ['paket_id' => $ujian->paket_id, 'kelas_id' => $ujian->kelas_id]) }}"
                class="inline-flex items-center gap-1.5 rounded-full border border-[#E5ECF6] bg-white px-4 py-1.5 text-[13px] font-medium text-[#1860C3] transition hover:border-[#71A9DB] hover:bg-[#EEF5FC]"
            >
                ← Kembali ke daftar ujian
            </a>

            <div class="flex items-center gap-2">
                @if ($prevUjian)
                    <a
                        href="{{ route('admin.ujian.show', $prevUjian) }}"
                        class="inline-flex items-center gap-1.5 rounded-full border border-[#E5ECF6] bg-white px-3.5 py-1.5 text-[12px] font-medium text-gray-700 transition hover:border-[#71A9DB] hover:text-[#1860C3]"
                        title="{{ $prevUjian->mataPelajaran->nama }} ({{ $prevUjian->kelas->nama }})"
                    >
                        ← {{ $prevUjian->mataPelajaran->nama }}
                    </a>
                @endif
                @if ($nextUjian)
                    <a
                        href="{{ route('admin.ujian.show', $nextUjian) }}"
                        class="inline-flex items-center gap-1.5 rounded-full bg-[#1860C3] px-3.5 py-1.5 text-[12px] font-semibold text-white transition hover:bg-[#3D80CB]"
                        title="{{ $nextUjian->mataPelajaran->nama }} ({{ $nextUjian->kelas->nama }})"
                    >
                        {{ $nextUjian->mataPelajaran->nama }} →
                    </a>
                @endif
            </div>
        </div>

        {{-- Header & Filter cepat --}}
        <div class="mb-5 rounded-2xl border border-[#E5ECF6] bg-white p-5 sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-[#EEF5FC] px-3 py-0.5 text-[12px] font-semibold text-[#1860C3]">
                            {{ $ujian->paket->nama }} · {{ $ujian->kelas->nama }}
                        </span>
                        <span class="rounded-full bg-[#F7F9FC] px-3 py-0.5 text-[12px] tabular-nums text-gray-600">
                            {{ $ujian->durasi_menit }} menit
                        </span>
                    </div>
                    <h1 class="mt-2 text-[22px] font-semibold text-navy-900 sm:text-[24px]">
                        {{ $ujian->mataPelajaran->nama }}
                    </h1>
                </div>

                {{-- Filter tipe & search soal --}}
                <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                    <div class="flex items-center gap-1 rounded-full bg-[#F7F9FC] p-1 text-[12px] font-medium">
                        <button
                            type="button"
                            @click="tipeFilter = 'all'"
                            class="rounded-full px-3 py-1 transition"
                            :class="tipeFilter === 'all' ? 'bg-[#1860C3] text-white' : 'text-gray-600 hover:text-navy-900'"
                        >
                            Semua ({{ $ujian->soal->count() }})
                        </button>
                        <button
                            type="button"
                            @click="tipeFilter = 'pg'"
                            class="rounded-full px-3 py-1 transition"
                            :class="tipeFilter === 'pg' ? 'bg-[#1860C3] text-white' : 'text-gray-600 hover:text-navy-900'"
                        >
                            PG ({{ $pgCount }})
                        </button>
                        @if ($essayCount > 0)
                            <button
                                type="button"
                                @click="tipeFilter = 'essay'"
                                class="rounded-full px-3 py-1 transition"
                                :class="tipeFilter === 'essay' ? 'bg-[#FFBF6B] text-[#663600]' : 'text-gray-600 hover:text-navy-900'"
                            >
                                Essay ({{ $essayCount }})
                            </button>
                        @endif
                        @if ($videoCount > 0)
                            <button
                                type="button"
                                @click="tipeFilter = 'video'"
                                class="rounded-full px-3 py-1 transition"
                                :class="tipeFilter === 'video' ? 'bg-[#3D80CB] text-white' : 'text-gray-600 hover:text-navy-900'"
                            >
                                Video ({{ $videoCount }})
                            </button>
                        @endif
                    </div>

                    <input
                        type="text"
                        x-model="search"
                        placeholder="Cari kata di soal..."
                        class="h-9 w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-3 text-[13px] text-gray-900 placeholder:text-gray-400 focus:border-[#1860C3] focus:bg-white focus:outline-none sm:w-52"
                    >
                </div>
            </div>

            {{-- Lompat nomor soal cepat --}}
            @if ($ujian->soal->isNotEmpty())
                <div class="mt-4 flex flex-wrap gap-1.5 border-t border-[#E5ECF6] pt-4">
                    @foreach ($ujian->soal as $index => $soal)
                        @php
                            $numClass = match ($soal->tipe) {
                                'essay' => 'bg-[#FFF6E8] text-[#9A5300] hover:bg-[#FFBF6B]/40',
                                'video' => 'bg-[#FFF1E6] text-[#9A4200] hover:bg-[#FFD6B3]',
                                default => 'bg-[#EEF5FC] text-[#1860C3] hover:bg-[#1860C3] hover:text-white',
                            };
                        @endphp
                        <a
                            href="#cek-soal-{{ $soal->id }}"
                            x-show="tipeFilter === 'all' || tipeFilter === '{{ $soal->tipe }}'"
                            class="flex h-8 w-8 items-center justify-center rounded-full text-[12px] font-semibold tabular-nums transition {{ $numClass }}"
                        >
                            {{ $index + 1 }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Daftar soal --}}
        <div class="space-y-4">
            @forelse ($ujian->soal as $index => $soal)
                @php
                    $soalHaystack = strtolower($soal->pertanyaan . ' ' . $soal->opsi->pluck('teks')->implode(' '));
                    $kunciOpsi = $soal->opsi->firstWhere('is_benar', true);
                @endphp
                <div
                    id="cek-soal-{{ $soal->id }}"
                    x-show="(tipeFilter === 'all' || tipeFilter === '{{ $soal->tipe }}') && (!search || {{ json_encode($soalHaystack) }}.includes(search.toLowerCase()))"
                    class="rounded-2xl border border-[#E5ECF6] bg-white p-5 sm:p-6"
                >
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-[#E5ECF6] pb-3 text-[13px]">
                        <div class="flex items-center gap-2">
                            <span class="rounded-full bg-[#EEF5FC] px-3 py-0.5 text-[12px] font-semibold tabular-nums text-[#1860C3]">
                                Soal {{ $index + 1 }}
                            </span>
                            <span class="rounded-full bg-[#F7F9FC] px-2.5 py-0.5 text-[12px] font-medium text-gray-600">
                                {{ $soal->tipe === 'pg' ? 'Pilihan ganda' : ($soal->tipe === 'video' ? 'Upload video' : 'Essay') }}
                            </span>
                        </div>

                        <div class="flex items-center gap-2">
                            @if ($soal->tipe === 'pg' && $kunciOpsi)
                                <span class="rounded-full bg-[#ECFDF3] px-3 py-0.5 text-[12px] font-semibold text-success">
                                    ✓ Kunci: {{ $kunciOpsi->label }}
                                </span>
                            @endif
                            <span class="text-[12px] tabular-nums text-gray-500">Bobot {{ number_format($soal->bobot, 0) }}</span>
                        </div>
                    </div>

                    <p class="mb-4 whitespace-pre-line text-[17px] leading-[1.75] text-gray-900">{{ $soal->pertanyaan }}</p>

                    @if ($soal->tipe === 'pg')
                        <div class="grid gap-2.5 sm:grid-cols-2">
                            @foreach ($soal->opsi as $opsi)
                                <div class="flex items-start gap-3 rounded-xl border px-3.5 py-2.5 text-[14px] {{ $opsi->is_benar ? 'border-success bg-[#ECFDF3]/60' : 'border-[#E5ECF6] bg-[#F7F9FC]/60' }}">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[13px] font-semibold {{ $opsi->is_benar ? 'bg-success text-white' : 'bg-white text-gray-600 border border-[#E5ECF6]' }}">
                                        {{ $opsi->label }}
                                    </span>
                                    <span class="pt-0.5 {{ $opsi->is_benar ? 'font-semibold text-gray-900' : 'text-gray-700' }}">
                                        {{ $opsi->teks }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @elseif ($soal->tipe === 'video')
                        <p class="rounded-xl bg-[#FFF1E6] px-3.5 py-2.5 text-[13px] text-[#9A4200]">
                            Jawaban upload video siswa (dinilai admin/guru).
                        </p>
                    @else
                        <p class="rounded-xl bg-[#FFF6E8] px-3.5 py-2.5 text-[13px] text-[#9A5300]">
                            Jawaban teks bebas (dinilai admin/guru).
                        </p>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-[#E5ECF6] bg-white p-8 text-center text-[14px] text-gray-500">
                    Belum ada soal untuk ujian ini.
                </div>
            @endforelse
        </div>
    </div>
</x-admin-layout>
