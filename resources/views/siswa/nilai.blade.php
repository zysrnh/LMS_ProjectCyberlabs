@php $examsOpen = \App\Models\ExamAccess::isOpen(); @endphp
<x-siswa-dashboard :siswa="$siswa" title="Nilai" :exams-open="$examsOpen">
    <div
        x-data="{
            activeAttempt: null,
            uploadingId: null,
            progress: {},
            errors: {},
            uploadedUrls: {},
            openVideoModal(payload) {
                this.activeAttempt = payload;
            },
            uploadVideo(attemptId, soalId, event) {
                const file = event.target.files[0];
                if (!file) return;

                if (file.size > 100 * 1024 * 1024) {
                    this.errors[soalId] = 'Ukuran video terlalu besar (maksimal 100 MB).';
                    event.target.value = '';
                    return;
                }

                this.uploadingId = soalId;
                this.progress[soalId] = 0;
                this.errors[soalId] = null;

                const formData = new FormData();
                formData.append('soal_id', soalId);
                formData.append('video', file);

                const xhr = new XMLHttpRequest();
                xhr.open('POST', `/ujian/${attemptId}/upload-video`, true);
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');

                xhr.upload.onprogress = (e) => {
                    if (e.lengthComputable) {
                        this.progress[soalId] = Math.round((e.loaded / e.total) * 100);
                    }
                };

                xhr.onload = () => {
                    this.uploadingId = null;
                    let data = {};
                    try { data = JSON.parse(xhr.responseText || '{}'); } catch (e) {}
                    if (xhr.status >= 200 && xhr.status < 300 && data.ok) {
                        this.progress[soalId] = 100;
                        this.uploadedUrls[soalId] = data.file_url;
                        if (this.activeAttempt) {
                            const target = this.activeAttempt.soals.find(s => s.id === soalId);
                            if (target) target.file_url = data.file_url;
                        }
                    } else {
                        this.errors[soalId] = data.message || 'Gagal mengunggah video.';
                    }
                };

                xhr.onerror = () => {
                    this.uploadingId = null;
                    this.errors[soalId] = 'Koneksi terputus saat mengunggah.';
                };

                xhr.send(formData);
            }
        }"
        class="flex flex-1 flex-col lg:min-h-0"
    >
        <div class="mb-4 shrink-0">
            <h1 class="text-[22px] font-semibold text-navy-900 sm:text-[24px]">Nilai &amp; Tugas Video</h1>
            <p class="mt-0.5 text-[13px] text-gray-500">
                Nilai tampil setelah disetujui guru. {{ $examsOpen ? 'Video praktik bisa diunggah sebelum dinilai.' : 'Unggahan video ditutup sementara.' }}
            </p>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-[#E5ECF6] bg-white">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-[#E5ECF6] bg-[#F7F9FC] text-[12px] font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-4 py-3">Mata pelajaran</th>
                        <th class="px-4 py-3 text-right">PG</th>
                        <th class="px-4 py-3 text-right">Essay</th>
                        <th class="px-4 py-3 text-right">Nilai akhir</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Video</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5ECF6] text-[13.5px]">
                    @forelse ($attempts as $attempt)
                        @php
                            $videoSoals = $attempt->ujian->soal ?? collect();
                            $jawabanMap = ($attempt->jawaban ?? collect())->keyBy('soal_id');
                            $videoPayload = $videoSoals->map(function ($s) use ($jawabanMap) {
                                $j = $jawabanMap->get($s->id);
                                return [
                                    'id' => $s->id,
                                    'urutan' => $s->urutan,
                                    'pertanyaan' => $s->pertanyaan,
                                    'file_url' => $j?->file_path ? asset('storage/' . $j->file_path) : null,
                                ];
                            })->values();
                            $uploadedCount = $videoPayload->whereNotNull('file_url')->count();
                            $canUploadLate = $examsOpen && $attempt->status === 'menunggu_penilaian' && $videoSoals->isNotEmpty();
                        @endphp
                        <tr class="h-[52px] transition duration-150 hover:bg-[#F7F9FC]">
                            <td class="px-4 py-2.5 font-medium text-gray-900">
                                {{ $attempt->ujian->mataPelajaran->nama }}
                            </td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-gray-800">
                                {{ $attempt->is_published && $attempt->nilai_pg !== null ? number_format($attempt->nilai_pg, 1) : '—' }}
                            </td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-gray-800">
                                {{ $attempt->is_published && $attempt->nilai_essay !== null ? number_format($attempt->nilai_essay, 1) : '—' }}
                            </td>
                            <td class="px-4 py-2.5 text-right font-semibold tabular-nums text-navy-900">
                                {{ $attempt->is_published && $attempt->nilai_akhir !== null ? number_format($attempt->nilai_akhir, 1) : '—' }}
                            </td>
                            <td class="px-4 py-2.5">
                                @if ($attempt->is_published)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#ECFDF3] px-2.5 py-0.5 text-[11.5px] font-medium text-success">
                                        <span class="h-1.5 w-1.5 rounded-full bg-success"></span>
                                        Diterbitkan
                                    </span>
                                @elseif ($attempt->status === 'berlangsung')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFF6E8] px-2.5 py-0.5 text-[11.5px] font-medium text-[#B86E00]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#FFBF6B]"></span>
                                        Berlangsung
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#EEF5FC] px-2.5 py-0.5 text-[11.5px] font-medium text-[#1860C3]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#71A9DB]"></span>
                                        Menunggu ACC
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                @if ($canUploadLate)
                                    <button
                                        type="button"
                                        @click='openVideoModal(@json(["attempt_id" => $attempt->id, "mapel" => $attempt->ujian->mataPelajaran->nama, "soals" => $videoPayload]))'
                                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[12px] font-semibold transition {{ $uploadedCount < $videoSoals->count() ? 'bg-[#FFF6E8] text-[#B86E00] hover:bg-[#FFBF6B]/40' : 'bg-[#EEF5FC] text-[#1860C3] hover:bg-[#1860C3] hover:text-white' }}"
                                    >
                                        {{ $uploadedCount < $videoSoals->count() ? 'Upload Video (' . $uploadedCount . '/' . $videoSoals->count() . ')' : 'Lihat / Ganti Video' }}
                                    </button>
                                @elseif ($videoSoals->isNotEmpty())
                                    <span class="text-[12px] text-gray-500">{{ $uploadedCount }}/{{ $videoSoals->count() }} terupload</span>
                                @else
                                    <span class="text-[12px] text-gray-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-[14px] text-gray-500">
                                Belum ada ujian yang dikerjakan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Modal Upload Video Susulan --}}
        <div
            x-show="activeAttempt"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-navy-900/50 p-4"
            @click.self="activeAttempt = null"
        >
            <div class="max-h-[85vh] w-full max-w-xl overflow-y-auto rounded-2xl border border-[#E5ECF6] bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between border-b border-[#E5ECF6] pb-3">
                    <div>
                        <h2 class="text-[17px] font-bold text-navy-900" x-text="'Upload Video — ' + (activeAttempt?.mapel || '')"></h2>
                        <p class="text-[12px] text-gray-500">Format MP4, MOV, MKV, WEBM, atau 3GP (maks. 100 MB).</p>
                    </div>
                    <button type="button" @click="activeAttempt = null" class="rounded-lg px-2.5 py-1 text-[13px] font-medium text-gray-500 hover:bg-[#F7F9FC]">Tutup</button>
                </div>

                <div class="space-y-4">
                    <template x-for="soal in (activeAttempt?.soals || [])" :key="soal.id">
                        <div class="rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] p-4">
                            <p class="mb-2 text-[13px] font-semibold text-navy-900" x-text="'Tugas Video #' + soal.urutan"></p>
                            <p class="mb-3 whitespace-pre-line text-[13px] text-gray-700" x-text="soal.pertanyaan"></p>

                            <input
                                type="file"
                                accept="video/mp4,video/quicktime,video/webm,video/x-matroska,video/x-m4v,video/3gpp,video/3gpp2"
                                @change="uploadVideo(activeAttempt.attempt_id, soal.id, $event)"
                                :disabled="uploadingId === soal.id"
                                class="block w-full rounded-xl border border-dashed border-[#71A9DB] bg-white p-3 text-[13px] text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-[#1860C3] file:px-3.5 file:py-1.5 file:text-[12px] file:font-medium file:text-white"
                            >

                            <div x-show="uploadingId === soal.id" x-cloak class="mt-2.5 space-y-1">
                                <div class="flex justify-between text-[12px] font-medium text-[#1860C3]">
                                    <span>Mengunggah video…</span>
                                    <span x-text="(progress[soal.id] ?? 0) + '%'"></span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-[#EEF5FC]">
                                    <div class="h-full rounded-full bg-[#1860C3]" :style="`width: ${progress[soal.id] ?? 0}%`"></div>
                                </div>
                            </div>

                            <p x-show="errors[soal.id]" x-cloak class="mt-2 text-[12px] text-danger" x-text="errors[soal.id]"></p>

                            <template x-if="uploadedUrls[soal.id] || soal.file_url">
                                <div class="mt-3 overflow-hidden rounded-xl border border-[#E5ECF6] bg-white p-2.5">
                                    <p class="mb-1.5 text-[11.5px] font-semibold text-success">Video terunggah</p>
                                    <video :src="uploadedUrls[soal.id] || soal.file_url" controls class="max-h-48 w-full rounded-lg bg-black"></video>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-siswa-dashboard>
