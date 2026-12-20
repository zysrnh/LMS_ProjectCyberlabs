<x-admin-layout>
    <x-slot:title>Detail hasil — {{ $attempt->user->name }}</x-slot:title>

    <div class="mb-4">
        <a
            href="{{ route('admin.hasil.index') }}"
            class="inline-flex items-center text-[14px] font-medium text-indigo-600 transition duration-150 hover:underline focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
        >
            ← Kembali ke hasil ujian
        </a>
    </div>

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4 border-b border-gray-200 pb-4">
        <div>
            <h1 class="mb-2 text-[24px] font-semibold text-navy-900">{{ $attempt->user->name }}</h1>
            <p class="text-[14px] text-gray-500">
                <span>{{ $attempt->ujian->paket->nama }}</span>
                <span class="mx-2">·</span>
                <span>{{ $attempt->ujian->kelas->nama }}</span>
                <span class="mx-2">·</span>
                <span>{{ $attempt->ujian->mataPelajaran->nama }}</span>
                <span class="mx-2">·</span>
                <span class="tabular-nums text-gray-900">PG: {{ $attempt->nilai_pg !== null ? number_format($attempt->nilai_pg, 1) : '—' }}</span>
                <span class="mx-2">·</span>
                <span class="tabular-nums text-gray-900">Essay: {{ $attempt->nilai_essay !== null ? number_format($attempt->nilai_essay, 1) : '—' }}</span>
                <span class="mx-2">·</span>
                <span class="font-semibold tabular-nums text-navy-900">Nilai akhir: {{ $attempt->nilai_akhir !== null ? number_format($attempt->nilai_akhir, 1) : '—' }}</span>
            </p>
        </div>

        @unless(auth()->user()->isPengawas())
        <div class="flex flex-wrap items-center gap-2">
            @if ($attempt->status !== 'berlangsung')
                <form method="POST" action="{{ route('admin.hasil.togglePublish', $attempt) }}">
                    @csrf
                    @method('PATCH')
                    <button
                        type="submit"
                        class="h-[44px] rounded border border-gray-200 bg-white px-4 text-[14px] font-medium transition duration-150 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2 {{ $attempt->is_published ? 'text-success' : 'text-navy-900' }}"
                    >
                        {{ $attempt->is_published ? '✓ Nilai diterbitkan' : 'ACC tampilkan nilai' }}
                    </button>
                </form>
            @endif

            <form
                method="POST"
                action="{{ route('admin.hasil.destroy', $attempt) }}"
                onsubmit="return confirm('Yakin reset ujian siswa ini? Semua jawaban pada percobaan ini akan dihapus dan siswa bisa mengerjakan ulang.');"
            >
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="h-[44px] rounded border border-red-200 bg-white px-4 text-[14px] font-medium text-red-600 transition duration-150 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-600 focus:ring-offset-2"
                >
                    Reset Ujian
                </button>
            </form>
        </div>
        @endunless
    </div>

    <form method="POST" action="{{ route('admin.hasil.nilai', $attempt) }}" class="space-y-6">
        @csrf
        @method('PATCH')

        @php
            $canGrade = auth()->user()->isGuru() || auth()->user()->isSuperadmin();
            $adaManual = $attempt->ujian->soal->whereIn('tipe', ['essay', 'video'])->isNotEmpty();
        @endphp

        @forelse ($attempt->ujian->soal as $index => $soal)
            @php
                $jawaban = $jawabanBySoal->get($soal->id);
                $opsiBenar = $soal->tipe === 'pg' ? $soal->opsi->firstWhere('is_benar', true) : null;
                $opsiDipilih = $soal->tipe === 'pg' ? $jawaban?->opsi : null;
                $isBenar = $opsiDipilih && $opsiDipilih->is_benar;
            @endphp

            <div class="rounded-lg border border-gray-200 bg-white p-5 sm:p-6">
                <div class="mb-3 flex items-center justify-between text-[13px] text-gray-500">
                    <span>Soal {{ $index + 1 }} · {{ $soal->tipe === 'pg' ? 'Pilihan ganda' : ($soal->tipe === 'video' ? 'Upload video' : 'Essay') }}</span>
                    <div class="flex items-center gap-3">
                        @if ($soal->tipe === 'pg')
                            @if (! $opsiDipilih)
                                <span class="font-medium text-gray-500">Belum dijawab</span>
                            @elseif ($soal->tipe === 'video')
                    @if ($jawaban?->file_path)
                        <div class="mb-4">
                            <video src="{{ asset('storage/'.$jawaban->file_path) }}" controls class="max-h-72 w-full rounded border border-gray-200 bg-gray-50"></video>
                        </div>
                    @else
                        <div class="mb-4 rounded border border-gray-200 bg-gray-50 p-4 text-[14px] text-gray-500">
                            Siswa belum mengunggah video.
                        </div>
                    @endif

                    <div class="max-w-[200px]">
                        <label for="skor_{{ $soal->id }}" class="mb-1.5 block text-[13px] font-medium text-gray-900">
                            Skor (0–{{ number_format($soal->bobot, 0) }})
                        </label>
                        <input @disabled(!$canGrade)
                            id="skor_{{ $soal->id }}"
                            type="number"
                            name="skor[{{ $soal->id }}]"
                            value="{{ old('skor.'.$soal->id, $jawaban?->skor) }}"
                            min="0"
                            max="{{ $soal->bobot }}"
                            step="0.5"
                            class="h-[44px] w-full rounded border {{ $errors->has('skor.'.$soal->id) ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] tabular-nums text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                        >
                        @error('skor.'.$soal->id)
                            <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                @elseif ($isBenar)
                                <span class="font-medium text-success">✓ Benar</span>
                            @elseif ($soal->tipe === 'video')
                    @if ($jawaban?->file_path)
                        <div class="mb-4">
                            <video src="{{ asset('storage/'.$jawaban->file_path) }}" controls class="max-h-72 w-full rounded border border-gray-200 bg-gray-50"></video>
                        </div>
                    @else
                        <div class="mb-4 rounded border border-gray-200 bg-gray-50 p-4 text-[14px] text-gray-500">
                            Siswa belum mengunggah video.
                        </div>
                    @endif

                    <div class="max-w-[200px]">
                        <label for="skor_{{ $soal->id }}" class="mb-1.5 block text-[13px] font-medium text-gray-900">
                            Skor (0–{{ number_format($soal->bobot, 0) }})
                        </label>
                        <input @disabled(!$canGrade)
                            id="skor_{{ $soal->id }}"
                            type="number"
                            name="skor[{{ $soal->id }}]"
                            value="{{ old('skor.'.$soal->id, $jawaban?->skor) }}"
                            min="0"
                            max="{{ $soal->bobot }}"
                            step="0.5"
                            class="h-[44px] w-full rounded border {{ $errors->has('skor.'.$soal->id) ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] tabular-nums text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                        >
                        @error('skor.'.$soal->id)
                            <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                                <span class="font-medium text-danger">✕ Salah</span>
                            @endif
                        @endif
                        <span class="tabular-nums">Bobot {{ number_format($soal->bobot, 0) }}</span>
                    </div>
                </div>

                <p class="mb-4 text-[17px] leading-[1.7] text-gray-900">{{ $soal->pertanyaan }}</p>

                @if ($soal->tipe === 'pg')
                    <div class="space-y-1.5 text-[14px]">
                        <div>
                            <span class="text-gray-500">Jawaban siswa:</span>
                            @if ($opsiDipilih)
                                <span class="font-medium {{ $isBenar ? 'text-success' : 'text-danger' }}">
                                    {{ $opsiDipilih->label }}. {{ $opsiDipilih->teks }}
                                </span>
                            @elseif ($soal->tipe === 'video')
                    @if ($jawaban?->file_path)
                        <div class="mb-4">
                            <video src="{{ asset('storage/'.$jawaban->file_path) }}" controls class="max-h-72 w-full rounded border border-gray-200 bg-gray-50"></video>
                        </div>
                    @else
                        <div class="mb-4 rounded border border-gray-200 bg-gray-50 p-4 text-[14px] text-gray-500">
                            Siswa belum mengunggah video.
                        </div>
                    @endif

                    <div class="max-w-[200px]">
                        <label for="skor_{{ $soal->id }}" class="mb-1.5 block text-[13px] font-medium text-gray-900">
                            Skor (0–{{ number_format($soal->bobot, 0) }})
                        </label>
                        <input @disabled(!$canGrade)
                            id="skor_{{ $soal->id }}"
                            type="number"
                            name="skor[{{ $soal->id }}]"
                            value="{{ old('skor.'.$soal->id, $jawaban?->skor) }}"
                            min="0"
                            max="{{ $soal->bobot }}"
                            step="0.5"
                            class="h-[44px] w-full rounded border {{ $errors->has('skor.'.$soal->id) ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] tabular-nums text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                        >
                        @error('skor.'.$soal->id)
                            <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                                <span class="text-gray-500">Tidak dijawab</span>
                            @endif
                        </div>

                        <div>
                            <span class="text-gray-500">Kunci jawaban:</span>
                            <span class="font-medium text-success">
                                @if ($opsiBenar)
                                    {{ $opsiBenar->label }}. {{ $opsiBenar->teks }}
                                @elseif ($soal->tipe === 'video')
                    @if ($jawaban?->file_path)
                        <div class="mb-4">
                            <video src="{{ asset('storage/'.$jawaban->file_path) }}" controls class="max-h-72 w-full rounded border border-gray-200 bg-gray-50"></video>
                        </div>
                    @else
                        <div class="mb-4 rounded border border-gray-200 bg-gray-50 p-4 text-[14px] text-gray-500">
                            Siswa belum mengunggah video.
                        </div>
                    @endif

                    <div class="max-w-[200px]">
                        <label for="skor_{{ $soal->id }}" class="mb-1.5 block text-[13px] font-medium text-gray-900">
                            Skor (0–{{ number_format($soal->bobot, 0) }})
                        </label>
                        <input @disabled(!$canGrade)
                            id="skor_{{ $soal->id }}"
                            type="number"
                            name="skor[{{ $soal->id }}]"
                            value="{{ old('skor.'.$soal->id, $jawaban?->skor) }}"
                            min="0"
                            max="{{ $soal->bobot }}"
                            step="0.5"
                            class="h-[44px] w-full rounded border {{ $errors->has('skor.'.$soal->id) ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] tabular-nums text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                        >
                        @error('skor.'.$soal->id)
                            <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                @elseif ($soal->kunci)
                                    {{ $soal->kunci }}
                                @elseif ($soal->tipe === 'video')
                    @if ($jawaban?->file_path)
                        <div class="mb-4">
                            <video src="{{ asset('storage/'.$jawaban->file_path) }}" controls class="max-h-72 w-full rounded border border-gray-200 bg-gray-50"></video>
                        </div>
                    @else
                        <div class="mb-4 rounded border border-gray-200 bg-gray-50 p-4 text-[14px] text-gray-500">
                            Siswa belum mengunggah video.
                        </div>
                    @endif

                    <div class="max-w-[200px]">
                        <label for="skor_{{ $soal->id }}" class="mb-1.5 block text-[13px] font-medium text-gray-900">
                            Skor (0–{{ number_format($soal->bobot, 0) }})
                        </label>
                        <input @disabled(!$canGrade)
                            id="skor_{{ $soal->id }}"
                            type="number"
                            name="skor[{{ $soal->id }}]"
                            value="{{ old('skor.'.$soal->id, $jawaban?->skor) }}"
                            min="0"
                            max="{{ $soal->bobot }}"
                            step="0.5"
                            class="h-[44px] w-full rounded border {{ $errors->has('skor.'.$soal->id) ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] tabular-nums text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                        >
                        @error('skor.'.$soal->id)
                            <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                                    —
                                @endif
                            </span>
                        </div>
                    </div>
                @elseif ($soal->tipe === 'video')
                    @if ($jawaban?->file_path)
                        <div class="mb-4">
                            <video src="{{ asset('storage/'.$jawaban->file_path) }}" controls class="max-h-72 w-full rounded border border-gray-200 bg-gray-50"></video>
                        </div>
                    @else
                        <div class="mb-4 rounded border border-gray-200 bg-gray-50 p-4 text-[14px] text-gray-500">
                            Siswa belum mengunggah video.
                        </div>
                    @endif

                    <div class="max-w-[200px]">
                        <label for="skor_{{ $soal->id }}" class="mb-1.5 block text-[13px] font-medium text-gray-900">
                            Skor (0–{{ number_format($soal->bobot, 0) }})
                        </label>
                        <input @disabled(!$canGrade)
                            id="skor_{{ $soal->id }}"
                            type="number"
                            name="skor[{{ $soal->id }}]"
                            value="{{ old('skor.'.$soal->id, $jawaban?->skor) }}"
                            min="0"
                            max="{{ $soal->bobot }}"
                            step="0.5"
                            class="h-[44px] w-full rounded border {{ $errors->has('skor.'.$soal->id) ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] tabular-nums text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                        >
                        @error('skor.'.$soal->id)
                            <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                    <div class="mb-4 rounded border border-gray-200 bg-gray-50 p-4 text-[15px] leading-[1.6] text-gray-900">
                        {{ $jawaban?->teks ?: 'Siswa belum mengisi jawaban.' }}
                    </div>

                    <div class="max-w-[200px]">
                        <label for="skor_{{ $soal->id }}" class="mb-1.5 block text-[13px] font-medium text-gray-900">
                            Skor (0–{{ number_format($soal->bobot, 0) }})
                        </label>
                        <input @disabled(!$canGrade)
                            id="skor_{{ $soal->id }}"
                            type="number"
                            name="skor[{{ $soal->id }}]"
                            value="{{ old('skor.'.$soal->id, $jawaban?->skor) }}"
                            min="0"
                            max="{{ $soal->bobot }}"
                            step="0.5"
                            class="h-[44px] w-full rounded border {{ $errors->has('skor.'.$soal->id) ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] tabular-nums text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                        >
                        @error('skor.'.$soal->id)
                            <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </div>
        @empty
            <div class="rounded-lg border border-gray-200 bg-white p-8 text-center text-[14px] text-gray-500">
                Belum ada soal pada ujian ini.
            </div>
        @endforelse

        @if ($adaManual && $canGrade)
            <div class="flex justify-end pt-2">
                <button
                    type="submit"
                    class="h-[44px] rounded bg-navy-900 px-6 text-[14px] font-medium text-white transition duration-150 hover:bg-navy-800 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                >
                    Simpan
                </button>
            </div>
        @endif
    </form>
</x-admin-layout>
