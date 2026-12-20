<x-admin-layout>
    <x-slot:title>{{ $ujian->mataPelajaran->nama }} — {{ $ujian->kelas->nama }}</x-slot:title>

    @php
        $pgCount = $ujian->soal->where('tipe', 'pg')->count();
        $essayCount = $ujian->soal->where('tipe', 'essay')->count();
        $videoCount = $ujian->soal->where('tipe', 'video')->count();
    @endphp

    <div x-data="{ tipeFilter: 'all', search: '', editingSoal: null }">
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
                        class="ui-primary inline-flex items-center gap-1.5 rounded-full bg-[#1860C3] px-3.5 py-1.5 text-[12px] font-semibold text-white transition hover:bg-[#3D80CB]"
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
                            :class="ui-primary tipeFilter === 'all' ? 'bg-[#1860C3] text-white' : 'text-gray-600 hover:text-navy-900'"
                        >
                            Semua ({{ $ujian->soal->count() }})
                        </button>
                        <button
                            type="button"
                            @click="tipeFilter = 'pg'"
                            class="rounded-full px-3 py-1 transition"
                            :class="ui-primary tipeFilter === 'pg' ? 'bg-[#1860C3] text-white' : 'text-gray-600 hover:text-navy-900'"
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
                            @php
                                $soalPayload = [
                                    'id' => $soal->id,
                                    'nomor' => $index + 1,
                                    'tipe' => $soal->tipe,
                                    'pertanyaan' => $soal->pertanyaan,
                                    'bobot' => $soal->bobot,
                                    'kunci_opsi_id' => $kunciOpsi?->id,
                                    'opsi' => $soal->opsi->map(fn ($o) => ['id' => $o->id, 'label' => $o->label, 'teks' => $o->teks])->values(),
                                    'action' => route('admin.ujian.soal.update', [$ujian, $soal]),
                                ];
                            @endphp
                            @unless(auth()->user()->isPengawas())
                            <button
                                type="button"
                                data-soal="{{ json_encode($soalPayload) }}"
                                @click="editingSoal = JSON.parse($el.dataset.soal)"
                                class="rounded-full border border-[#E5ECF6] bg-[#F7F9FC] px-3 py-0.5 text-[12px] font-semibold text-[#1860C3] transition hover:border-[#71A9DB] hover:bg-[#EEF5FC]"
                            >
                                Edit soal
                            </button>
                            @endunless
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

        @unless(auth()->user()->isPengawas())
        {{-- Modal Edit Soal --}}
        <div
            x-show="editingSoal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-navy-900/50 p-4"
            @click.self="editingSoal = null"
        >
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-[#E5ECF6] bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between border-b border-[#E5ECF6] pb-3">
                    <h2 class="text-[17px] font-bold text-navy-900" x-text="'Edit Soal #' + (editingSoal?.nomor || '')"></h2>
                    <button type="button" @click="editingSoal = null" class="rounded-lg px-2.5 py-1 text-[13px] font-medium text-gray-500 hover:bg-[#F7F9FC]">Tutup</button>
                </div>

                <form method="POST" :action="editingSoal?.action || ''" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="mb-1.5 block text-[13px] font-medium text-gray-700">Pertanyaan</label>
                        <textarea
                            name="pertanyaan"
                            rows="4"
                            required
                            x-model="editingSoal.pertanyaan"
                            class="w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] p-3 text-[14px] text-gray-900 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                        ></textarea>
                    </div>

                    <div class="w-36">
                        <label class="mb-1.5 block text-[13px] font-medium text-gray-700">Bobot Nilai</label>
                        <input
                            type="number"
                            step="0.5"
                            min="0.1"
                            max="100"
                            name="bobot"
                            required
                            x-model="editingSoal.bobot"
                            class="h-[40px] w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-3 text-[14px] tabular-nums text-gray-900 focus:border-[#1860C3] focus:bg-white focus:outline-none"
                        >
                    </div>

                    <template x-if="editingSoal && editingSoal.tipe === 'pg'">
                        <div class="space-y-2.5 border-t border-[#E5ECF6] pt-3">
                            <p class="text-[13px] font-semibold text-navy-900">Opsi Jawaban &amp; Kunci Benar</p>
                            <template x-for="opt in editingSoal.opsi" :key="opt.id">
                                <div class="flex items-center gap-2.5">
                                    <label class="flex shrink-0 cursor-pointer items-center gap-1.5 rounded-lg border border-[#E5ECF6] bg-[#F7F9FC] px-2.5 py-2 text-[12.5px] font-semibold text-gray-700">
                                        <input
                                            type="radio"
                                            name="kunci_opsi_id"
                                            :value="opt.id"
                                            :checked="Number(editingSoal.kunci_opsi_id) === Number(opt.id)"
                                            @change="editingSoal.kunci_opsi_id = opt.id"
                                            class="text-[#1860C3] focus:ring-[#71A9DB]"
                                        >
                                        <span x-text="opt.label"></span>
                                    </label>
                                    <input
                                        type="text"
                                        :name="'opsi[' + opt.id + ']'"
                                        x-model="opt.teks"
                                        required
                                        class="h-[40px] flex-1 rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] px-3 text-[13.5px] text-gray-900 focus:border-[#1860C3] focus:bg-white focus:outline-none"
                                    >
                                </div>
                            </template>
                        </div>
                    </template>

                    <div class="flex items-center justify-end gap-2.5 border-t border-[#E5ECF6] pt-4">
                        <button
                            type="button"
                            @click="editingSoal = null"
                            class="h-[40px] rounded-xl border border-[#E5ECF6] bg-white px-4 text-[13px] font-medium text-gray-600 hover:bg-[#F7F9FC]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="ui-primary h-[40px] rounded-xl bg-[#1860C3] px-5 text-[13px] font-semibold text-white transition hover:bg-[#3D80CB]"
                        >
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endunless
    </div>
</x-admin-layout>
