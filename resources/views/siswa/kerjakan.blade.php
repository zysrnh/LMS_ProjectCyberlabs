<x-siswa-layout>
    <x-slot:title>{{ $attempt->ujian->mataPelajaran->nama }}</x-slot:title>

    <div
        x-data="examApp({
            attemptId: {{ $attempt->id }},
            questions: @js($questions),
            remainingSeconds: {{ $remainingSeconds }},
            saveUrl: @js(route('ujian.simpan', $attempt)),
            uploadVideoUrl: @js(route('ujian.uploadVideo', $attempt)),
            submitUrl: @js(route('ujian.submit', $attempt)),
            csrfToken: @js(csrf_token())
        })"
        x-init="init()"
        @keydown.window.arrow-right="if (viewMode === 'single' && document.activeElement.tagName !== 'TEXTAREA') next()"
        @keydown.window.arrow-left="if (viewMode === 'single' && document.activeElement.tagName !== 'TEXTAREA') prev()"
        @mousemove.window="mx = ($event.clientX / window.innerWidth - 0.5) * 18; my = ($event.clientY / window.innerHeight - 0.5) * 18"
        :class="viewMode === 'single' ? 'lg:h-screen lg:flex lg:flex-col lg:overflow-hidden lg:pb-0' : 'pb-16'"
        class="relative min-h-screen overflow-x-hidden bg-[#F7F9FC]"
    >
        {{-- Ornamen pastel terbang lembut di background --}}
        <div class="pointer-events-none fixed inset-0 z-0 overflow-hidden opacity-60" aria-hidden="true">
            <div
                class="absolute -left-16 top-20 h-52 w-52 rounded-full bg-[#FFD6B3]/45 transition-transform duration-500 ease-out"
                :style="`transform: translate3d(${mx * 0.4}px, ${my * 0.4}px, 0)`"
            ></div>
            <div
                class="absolute -right-20 top-16 h-64 w-64 rounded-full bg-[#71A9DB]/20 transition-transform duration-500 ease-out"
                :style="`transform: translate3d(${-mx * 0.5}px, ${my * 0.5}px, 0)`"
            ></div>
            <div
                class="absolute -bottom-16 left-1/4 h-48 w-48 rounded-full bg-[#71A9DB]/15 transition-transform duration-500 ease-out"
                :style="`transform: translate3d(${mx * 0.35}px, ${-my * 0.35}px, 0)`"
            ></div>

            <div
                class="hidden lg:block absolute left-10 bottom-20 transition-transform duration-300 ease-out"
                :style="`transform: translate3d(${mx * 0.7}px, ${-my * 0.7}px, 0)`"
            >
                <svg class="h-12 w-12 animate-float-slow" viewBox="0 0 64 64" fill="none">
                    <circle cx="32" cy="32" r="13" fill="#FFD6B3"/>
                    <ellipse cx="32" cy="32" rx="25" ry="8" transform="rotate(-18 32 32)" stroke="#71A9DB" stroke-width="2.5"/>
                </svg>
            </div>

            <div
                class="hidden lg:block absolute right-12 bottom-24 transition-transform duration-300 ease-out"
                :style="`transform: translate3d(${-mx * 0.7}px, ${-my * 0.7}px, 0)`"
            >
                <svg class="h-8 w-8 animate-twinkle text-[#FFBF6B]" viewBox="0 0 36 36" fill="currentColor">
                    <path d="M18 0L22.2 13.8L36 18L22.2 22.2L18 36L13.8 22.2L0 18L13.8 13.8L18 0Z"/>
                </svg>
            </div>
        </div>
        {{-- Header atas --}}
        <header class="sticky top-0 z-30 shrink-0 border-b border-[#E5ECF6] bg-white">
            <div class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-2.5 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('images/brand/symbol.svg?v=kit2') }}" alt="Logo CSBI" class="h-8 w-8 shrink-0 object-contain">
                    <div class="min-w-0">
                        <h1 class="truncate text-[15px] font-semibold text-navy-900 sm:text-[16px]">
                            {{ $attempt->ujian->mataPelajaran->nama }}
                        </h1>
                        <p class="truncate text-[12px] text-gray-500">
                            {{ $attempt->ujian->kelas->paket->nama }} · {{ $attempt->ujian->kelas->nama }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    {{-- Mode switch --}}
                    <div class="inline-grid grid-cols-2 gap-1 rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] p-1">
                        <button
                            type="button"
                            @click="viewMode = 'single'"
                            class="rounded-lg px-3 py-1.5 text-[12px] font-medium transition duration-150"
                            :class="ui-primary viewMode === 'single' ? 'bg-[#1860C3] text-white' : 'text-gray-600 hover:text-[#1860C3]'"
                        >
                            Per soal
                        </button>
                        <button
                            type="button"
                            @click="viewMode = 'scroll'"
                            class="rounded-lg px-3 py-1.5 text-[12px] font-medium transition duration-150"
                            :class="ui-primary viewMode === 'scroll' ? 'bg-[#1860C3] text-white' : 'text-gray-600 hover:text-[#1860C3]'"
                        >
                            Semua soal
                        </button>
                    </div>

                    <span
                        x-show="violations > 0"
                        x-cloak
                        class="rounded-full bg-[#FFF6E8] px-3 py-1 text-[12px] font-semibold tabular-nums text-[#B86E00]"
                        x-text="'Pelanggaran ' + violations + '/3'"
                    ></span>

                    <span class="hidden text-[12px] text-gray-500 sm:inline" x-text="saveLabel"></span>

                    <button
                        type="button"
                        @click="showSubmitModal = true"
                        class="rounded-xl bg-navy-900 px-4 py-2 text-[13px] font-semibold text-white transition hover:bg-navy-800"
                    >
                        Kumpulkan
                    </button>
                </div>
            </div>
        </header>

        <div
            :class="viewMode === 'single' ? 'lg:flex lg:flex-1 lg:flex-col lg:min-h-0 lg:py-3.5' : 'pt-6'"
            class="relative z-10 mx-auto w-full max-w-6xl px-4 sm:px-6"
        >
            {{-- Bar Nomor Soal Horizontal + Kotak Timer --}}
            <div class="animate-fade-up mb-3.5 flex shrink-0 flex-col gap-3 rounded-2xl border border-[#E5ECF6] bg-white p-3 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div class="flex flex-wrap items-center gap-2">
                    <template x-for="(q, idx) in questions" :key="q.id">
                        <button
                            type="button"
                            @click="goTo(idx, q.id)"
                            class="relative flex h-9 w-9 items-center justify-center rounded-full text-[13px] font-semibold tabular-nums transition-all duration-200 hover:scale-105 active:scale-95 focus:outline-none"
                            :class="ui-primary currentIndex === idx && viewMode === 'single'
                                ? 'scale-110 bg-[#1860C3] text-white shadow-sm ring-4 ring-[#71A9DB]/30'
                                : (isAnswered(q)
                                    ? 'border border-[#71A9DB]/50 bg-[#EEF5FC] text-[#1860C3] hover:bg-[#71A9DB]/25'
                                    : 'border border-[#E5ECF6] bg-[#F7F9FC] text-gray-500 hover:border-[#71A9DB]')"
                        >
                            <span x-text="idx + 1"></span>
                            <span
                                x-show="q.is_ragu"
                                x-cloak
                                class="absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full border-2 border-white bg-[#FFBF6B]"
                            ></span>
                        </button>
                    </template>
                </div>

                {{-- Kotak Timer Jelas --}}
                <div
                    class="flex shrink-0 flex-col items-center justify-center rounded-xl border px-5 py-2.5 text-center"
                    :class="remaining <= 300 ? 'border-red-200 bg-red-50 text-red-600' : 'border-[#FFD6B3] bg-[#FFF6E8] text-[#9A5300]'"
                >
                    <span class="text-[11px] font-medium uppercase tracking-wider opacity-80">Waktu tersisa</span>
                    <span class="text-[20px] font-bold leading-tight tabular-nums" x-text="formattedTime"></span>
                </div>
            </div>

            {{-- MODE 1: PER SOAL (COMPACT 1 LAYAR PENUH) --}}
            <div x-show="viewMode === 'single'" class="lg:flex lg:flex-1 lg:flex-col lg:min-h-0">
                <template x-if="currentQuestion">
                    <div class="animate-fade-up lg:flex lg:flex-1 lg:flex-col lg:min-h-0">
                        <div class="grid items-stretch gap-4 lg:flex-1 lg:min-h-0 lg:grid-cols-12">
                            {{-- Kolom Kiri: Pertanyaan + Progress --}}
                            <div class="flex flex-col justify-between rounded-2xl border border-[#E5ECF6] bg-white p-5 shadow-sm sm:p-6 lg:col-span-6 lg:min-h-0">
                                <div class="flex flex-col lg:min-h-0 lg:flex-1">
                                    <div class="mb-3.5 flex shrink-0 items-center justify-between gap-2 border-b border-[#E5ECF6] pb-3">
                                        <span class="rounded-full bg-[#EEF5FC] px-3 py-1 text-[12px] font-semibold tabular-nums text-[#1860C3]">
                                            Soal <span x-text="currentIndex + 1"></span> dari <span x-text="questions.length"></span>
                                        </span>
                                        <span class="rounded-full bg-[#FFF6E8] px-3 py-1 text-[12px] font-medium text-[#9A5300]" x-text="typeLabel(currentQuestion.tipe)"></span>
                                    </div>

                                    <div class="lg:min-h-0 lg:flex-1 lg:overflow-y-auto lg:pr-2">
                                        <p class="whitespace-pre-line text-[17px] leading-[1.7] text-gray-900 sm:text-[18.5px]" x-text="currentQuestion.pertanyaan"></p>
                                    </div>
                                </div>

                                {{-- Progress pengerjaan di bawah kartu soal --}}
                                <div class="mt-4 shrink-0 border-t border-[#E5ECF6] pt-3">
                                    <div class="mb-2 flex items-center justify-between text-[12px] text-gray-500">
                                        <span>Progress pengerjaan</span>
                                        <span class="font-semibold tabular-nums text-[#1860C3]">
                                            <span x-text="answeredCount"></span> / <span x-text="questions.length"></span> terjawab
                                        </span>
                                    </div>
                                    <div class="h-2 w-full overflow-hidden rounded-full bg-[#EEF5FC]">
                                        <div
                                            class="h-full rounded-full bg-[#1860C3] transition-all duration-300"
                                            :style="`width: ${questions.length ? Math.round((answeredCount / questions.length) * 100) : 0}%`"
                                        ></div>
                                    </div>
                                </div>
                            </div>

                            {{-- Kolom Kanan: Jawaban --}}
                            <div class="lg:col-span-6 lg:min-h-0 lg:overflow-y-auto">
                                {{-- Pilihan Ganda --}}
                                <template x-if="currentQuestion.tipe === 'pg'">
                                    <div class="space-y-3">
                                        <template x-for="opsi in currentQuestion.opsi" :key="opsi.id">
                                            <button
                                                type="button"
                                                @click="selectOpsi(currentQuestion, opsi.id)"
                                                class="group flex min-h-[64px] w-full items-center justify-between gap-4 rounded-2xl border p-4 text-left transition duration-200 hover:-translate-y-0.5 hover:shadow-sm active:scale-[0.99] focus:outline-none focus:ring-2 focus:ring-[#71A9DB]"
                                                :class="ui-primary currentQuestion.opsi_id === opsi.id
                                                    ? 'border-[#1860C3] bg-[#1860C3] text-white shadow-sm'
                                                    : 'border-[#E5ECF6] bg-white text-gray-900 hover:border-[#71A9DB] hover:bg-[#EEF5FC]/50'"
                                            >
                                                <div class="flex items-center gap-4">
                                                    <span
                                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[15px] font-semibold transition duration-150"
                                                        :class="currentQuestion.opsi_id === opsi.id
                                                            ? 'bg-white text-[#1860C3]'
                                                            : 'bg-[#EEF5FC] text-[#1860C3] group-hover:bg-[#1860C3] group-hover:text-white'"
                                                        x-text="opsi.label"
                                                    ></span>
                                                    <span class="text-[17px] leading-[1.6] sm:text-[18px]" x-text="opsi.teks"></span>
                                                </div>

                                                <span
                                                    x-show="currentQuestion.opsi_id === opsi.id"
                                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/20 text-[12px] font-bold text-white"
                                                >
                                                    ✓
                                                </span>
                                            </button>
                                        </template>
                                    </div>
                                </template>

                                {{-- Essay --}}
                                <template x-if="currentQuestion.tipe === 'essay'">
                                    <div class="rounded-2xl border border-[#E5ECF6] bg-white p-6">
                                        <label class="mb-2 block text-[13px] font-semibold text-navy-900">Jawaban Essay</label>
                                        <textarea
                                            x-model="currentQuestion.teks"
                                            @input="onEssayInput(currentQuestion)"
                                            rows="9"
                                            placeholder="Tulis jawaban Anda dengan lengkap dan jelas..."
                                            class="w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] p-4 text-[17px] leading-[1.75] text-gray-900 placeholder:text-gray-400 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                                        ></textarea>
                                    </div>
                                </template>

                                {{-- Video --}}
                                <template x-if="currentQuestion.tipe === 'video'">
                                    <div class="rounded-2xl border border-[#E5ECF6] bg-white p-5">
                                        <label class="mb-1.5 block text-[13px] font-semibold text-navy-900">Upload Video Jawaban</label>
                                        <p class="mb-3 text-[12.5px] text-gray-500">
                                            Format MP4, MOV, MKV, WEBM, atau 3GP (maks. 100 MB). Bisa diupload sekarang atau menyusul di menu <strong>Nilai</strong> setelah ujian.
                                        </p>

                                        <input
                                            type="file"
                                            accept="video/mp4,video/quicktime,video/webm,video/x-matroska,video/x-m4v,video/3gpp,video/3gpp2"
                                            @change="uploadVideo(currentQuestion, $event)"
                                            :disabled="uploadingId === currentQuestion.id"
                                            class="block w-full rounded-xl border border-dashed border-[#71A9DB] bg-[#EEF5FC]/50 p-3 text-[13.5px] text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-[#1860C3] file:px-3.5 file:py-1.5 file:text-[12.5px] file:font-medium file:text-white hover:file:bg-[#3D80CB]"
                                        >

                                        <div x-show="uploadingId === currentQuestion.id" x-cloak class="mt-2.5 space-y-1.5">
                                            <div class="flex items-center justify-between text-[12px] font-medium text-[#1860C3]">
                                                <span>Sedang mengunggah video…</span>
                                                <span class="tabular-nums" x-text="(uploadProgress[currentQuestion.id] ?? 0) + '%'"></span>
                                            </div>
                                            <div class="h-2 w-full overflow-hidden rounded-full bg-[#EEF5FC]">
                                                <div
                                                    class="h-full rounded-full bg-[#1860C3] transition-all duration-150"
                                                    :style="`width: ${uploadProgress[currentQuestion.id] ?? 0}%`"
                                                ></div>
                                            </div>
                                        </div>
                                        <p x-show="uploadErrors[currentQuestion.id]" x-cloak class="mt-2.5 text-[12.5px] text-danger" x-text="uploadErrors[currentQuestion.id]"></p>

                                        <template x-if="currentQuestion.file_url">
                                            <div class="mt-3 overflow-hidden rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] p-2.5">
                                                <p class="mb-1.5 text-[12px] font-semibold text-success">Video berhasil diunggah</p>
                                                <video :src="currentQuestion.file_url" controls class="max-h-44 w-full rounded-lg bg-black"></video>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Bar Navigasi Bawah --}}
                        <div class="mt-3.5 flex shrink-0 flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E5ECF6] bg-white p-3 sm:px-5">
                            <button
                                type="button"
                                @click="toggleRagu(currentQuestion)"
                                class="inline-flex h-[44px] items-center gap-2 rounded-xl border px-4 text-[14px] font-medium transition duration-150"
                                :class="currentQuestion.is_ragu
                                    ? 'border-[#FFBF6B] bg-[#FFF6E8] text-[#9A5300]'
                                    : 'border-[#E5ECF6] bg-[#F7F9FC] text-gray-700 hover:border-[#FFBF6B] hover:bg-[#FFF6E8]'"
                            >
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0l2.77-.693a9 9 0 016.208.682l.108.054a9 9 0 006.086.71l3.114-.732a48.524 48.524 0 01-.005-10.499l-3.11.732a9 9 0 01-6.085-.711l-.108-.054a9 9 0 00-6.208-.682L3 4.5M3 15V4.5"/>
                                </svg>
                                <span x-text="currentQuestion.is_ragu ? 'Ditandai ragu-ragu' : 'Tandai soal'"></span>
                            </button>

                            <div class="flex items-center gap-3">
                                <button
                                    type="button"
                                    @click="prev()"
                                    :disabled="currentIndex === 0"
                                    class="inline-flex h-[44px] items-center gap-2 rounded-xl border border-[#E5ECF6] bg-white px-5 text-[14px] font-medium text-navy-900 transition hover:bg-[#F7F9FC] disabled:opacity-40"
                                >
                                    ← Sebelumnya
                                </button>

                                <button
                                    type="button"
                                    x-show="currentIndex < questions.length - 1"
                                    @click="next()"
                                    class="ui-primary group inline-flex h-[44px] items-center gap-2 rounded-xl bg-[#1860C3] px-6 text-[14px] font-semibold text-white transition duration-150 hover:-translate-y-0.5 hover:bg-[#3D80CB] hover:shadow-sm active:scale-[0.99]"
                                >
                                    <span>Selanjutnya</span>
                                    <span class="transition-transform duration-150 group-hover:translate-x-1">→</span>
                                </button>

                                <button
                                    type="button"
                                    x-show="currentIndex === questions.length - 1"
                                    @click="showSubmitModal = true"
                                    class="inline-flex h-[44px] items-center gap-2 rounded-xl bg-navy-900 px-6 text-[14px] font-semibold text-white transition hover:bg-navy-800"
                                >
                                    Kumpulkan ujian
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- MODE 2: SEMUA SOAL (SCROLL KE BAWAH, DIPISAH PER TIPE) --}}
            <div x-show="viewMode === 'scroll'" x-cloak class="mx-auto max-w-4xl space-y-8">
                <template x-for="group in groupedQuestions" :key="group.tipe">
                    <section class="space-y-4">
                        <div class="flex items-center justify-between rounded-2xl border border-[#71A9DB]/40 bg-[#EEF5FC] px-5 py-3">
                            <h2 class="text-[16px] font-semibold text-[#1860C3]" x-text="group.title"></h2>
                            <span class="text-[13px] font-medium tabular-nums text-[#3D80CB]" x-text="group.items.length + ' soal'"></span>
                        </div>

                        <template x-for="entry in group.items" :key="entry.q.id">
                            <div :id="'soal-' + entry.q.id" class="rounded-2xl border border-[#E5ECF6] bg-white p-6">
                                <div class="mb-3 flex items-center justify-between">
                                    <span class="rounded-full bg-[#EEF5FC] px-3 py-1 text-[12px] font-semibold tabular-nums text-[#1860C3]">
                                        Soal <span x-text="entry.globalIndex + 1"></span>
                                    </span>
                                    <button
                                        type="button"
                                        @click="toggleRagu(entry.q)"
                                        class="rounded-full px-3 py-1 text-[12px] font-medium transition"
                                        :class="entry.q.is_ragu ? 'bg-[#FFF6E8] text-[#9A5300]' : 'bg-[#F7F9FC] text-gray-500 hover:text-gray-800'"
                                        x-text="entry.q.is_ragu ? 'Ditandai ragu-ragu' : 'Tandai soal'"
                                    ></button>
                                </div>

                                <p class="mb-5 whitespace-pre-line text-[19px] leading-[1.8] text-gray-900 sm:text-[20px]" x-text="entry.q.pertanyaan"></p>

                                {{-- PG --}}
                                <template x-if="entry.q.tipe === 'pg'">
                                    <div class="grid gap-2.5 sm:grid-cols-2">
                                        <template x-for="opsi in entry.q.opsi" :key="opsi.id">
                                            <button
                                                type="button"
                                                @click="selectOpsi(entry.q, opsi.id)"
                                                class="flex min-h-[54px] w-full items-center gap-3 rounded-xl border p-3.5 text-left transition duration-150"
                                                :class="ui-primary entry.q.opsi_id === opsi.id
                                                    ? 'border-[#1860C3] bg-[#1860C3] text-white'
                                                    : 'border-[#E5ECF6] bg-[#F7F9FC] text-gray-900 hover:border-[#71A9DB] hover:bg-white'"
                                            >
                                                <span
                                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-[14px] font-semibold"
                                                    :class="entry.q.opsi_id === opsi.id ? 'bg-white text-[#1860C3]' : 'bg-white text-[#1860C3]'"
                                                    x-text="opsi.label"
                                                ></span>
                                                <span class="text-[16px] leading-[1.6] sm:text-[17px]" x-text="opsi.teks"></span>
                                            </button>
                                        </template>
                                    </div>
                                </template>

                                {{-- Essay --}}
                                <template x-if="entry.q.tipe === 'essay'">
                                    <textarea
                                        x-model="entry.q.teks"
                                        @input="onEssayInput(entry.q)"
                                        rows="5"
                                        placeholder="Tulis jawaban Anda di sini..."
                                        class="w-full rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] p-4 text-[17px] leading-[1.7] text-gray-900 focus:border-[#1860C3] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#71A9DB]/30"
                                    ></textarea>
                                </template>

                                {{-- Video --}}
                                <template x-if="entry.q.tipe === 'video'">
                                    <div>
                                        <input
                                            type="file"
                                            accept="video/mp4,video/quicktime,video/webm,video/x-matroska,video/x-m4v,video/3gpp,video/3gpp2"
                                            @change="uploadVideo(entry.q, $event)"
                                            :disabled="uploadingId === entry.q.id"
                                            class="block w-full rounded-xl border border-dashed border-[#71A9DB] bg-[#EEF5FC]/50 p-3.5 text-[14px] text-gray-700 file:mr-4 file:rounded-lg file:border-0 file:bg-[#1860C3] file:px-4 file:py-2 file:text-[13px] file:font-medium file:text-white"
                                        >
                                        <div x-show="uploadingId === entry.q.id" x-cloak class="mt-2.5 space-y-1.5">
                                            <div class="flex items-center justify-between text-[12px] font-medium text-[#1860C3]">
                                                <span>Mengunggah video…</span>
                                                <span class="tabular-nums" x-text="(uploadProgress[entry.q.id] ?? 0) + '%'"></span>
                                            </div>
                                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#EEF5FC]">
                                                <div
                                                    class="h-full rounded-full bg-[#1860C3] transition-all duration-150"
                                                    :style="`width: ${uploadProgress[entry.q.id] ?? 0}%`"
                                                ></div>
                                            </div>
                                        </div>
                                        <p x-show="uploadErrors[entry.q.id]" x-cloak class="mt-2 text-[13px] text-danger" x-text="uploadErrors[entry.q.id]"></p>
                                        <template x-if="entry.q.file_url">
                                            <video :src="entry.q.file_url" controls class="mt-3 max-h-60 w-full rounded-xl bg-black"></video>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </section>
                </template>

                <div class="flex justify-end pt-2">
                    <button
                        type="button"
                        @click="showSubmitModal = true"
                        class="h-[46px] rounded-xl bg-navy-900 px-8 text-[14px] font-semibold text-white transition hover:bg-navy-800"
                    >
                        Kumpulkan semua jawaban
                    </button>
                </div>
            </div>
        </div>

        {{-- Modal peringatan pelanggaran --}}
        <div
            x-show="showViolationModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-navy-900/40 p-4"
        >
            <div class="w-full max-w-[420px] rounded-2xl bg-white p-6 shadow-lg">
                <div class="mb-3 rounded-xl border border-[#FFBF6B] bg-[#FFF6E8] px-3.5 py-2 text-[13px] font-semibold text-[#9A5300]">
                    Peringatan pelanggaran (<span class="tabular-nums" x-text="violations"></span>/3)
                </div>
                <h2 class="mb-2 text-[18px] font-semibold text-navy-900">Jangan tinggalkan halaman ujian</h2>
                <p class="mb-6 text-[14px] text-gray-500">
                    Anda terdeteksi berpindah tab atau keluar dari jendela ujian. Jika mencapai 3 pelanggaran, ujian akan otomatis dikirim tanpa pengecualian.
                </p>
                <div class="flex justify-end">
                    <button
                        type="button"
                        @click="showViolationModal = false"
                        class="ui-primary h-[44px] rounded-xl bg-[#1860C3] px-5 text-[14px] font-semibold text-white transition hover:bg-[#3D80CB]"
                    >
                        Saya mengerti
                    </button>
                </div>
            </div>
        </div>

        {{-- Modal konfirmasi submit --}}
        <div
            x-show="showSubmitModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-navy-900/40 p-4"
            @click.self="showSubmitModal = false"
        >
            <div class="w-full max-w-[420px] rounded-2xl bg-white p-6 shadow-lg">
                <h2 class="mb-2 text-[18px] font-semibold text-navy-900">Kumpulkan ujian?</h2>
                <p class="mb-6 text-[14px] text-gray-500">
                    <span x-show="unansweredCount > 0">
                        Masih ada <strong class="text-gray-900" x-text="unansweredCount"></strong> soal yang belum dijawab. Jawaban tidak dapat diubah setelah dikirim.
                    </span>
                    <span x-show="unansweredCount === 0">
                        Semua soal sudah dijawab. Jawaban tidak dapat diubah setelah dikirim.
                    </span>
                </p>

                <div class="flex items-center justify-end gap-3">
                    <button
                        type="button"
                        @click="showSubmitModal = false"
                        :disabled="submitting"
                        class="h-[44px] rounded-xl border border-[#E5ECF6] bg-white px-4 text-[14px] font-medium text-navy-900 transition hover:bg-[#F7F9FC]"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitExam()"
                        :disabled="submitting"
                        class="ui-primary h-[44px] rounded-xl bg-[#1860C3] px-5 text-[14px] font-semibold text-white transition hover:bg-[#3D80CB] disabled:opacity-40"
                    >
                        <span x-text="submitting ? 'Mengirim…' : 'Kirim jawaban'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function examApp(config) {
            return {
                attemptId: config.attemptId,
                questions: config.questions,
                viewMode: 'single',
                currentIndex: 0,
                remaining: config.remainingSeconds,
                mx: 0,
                my: 0,
                saveStatus: 'saved',
                saveTimer: null,
                countdownTimer: null,
                showSubmitModal: false,
                showViolationModal: false,
                violations: Number(localStorage.getItem('exam_violations_' + config.attemptId) || 0),
                lastViolationAt: 0,
                uploadingId: null,
                uploadProgress: {},
                uploadErrors: {},
                submitting: false,

                get currentQuestion() {
                    return this.questions[this.currentIndex] || null;
                },

                get groupedQuestions() {
                    const defs = [
                        { tipe: 'pg', title: 'Bagian A · Pilihan ganda', shortTitle: 'Pilihan ganda' },
                        { tipe: 'essay', title: 'Bagian B · Essay', shortTitle: 'Essay' },
                        { tipe: 'video', title: 'Bagian C · Upload video', shortTitle: 'Upload video' },
                    ];
                    return defs
                        .map(d => {
                            const items = [];
                            this.questions.forEach((q, idx) => {
                                if (q.tipe === d.tipe) {
                                    items.push({ q, globalIndex: idx });
                                }
                            });
                            return { ...d, items };
                        })
                        .filter(g => g.items.length > 0);
                },

                get unansweredCount() {
                    return this.questions.filter(q => !this.isAnswered(q)).length;
                },

                get answeredCount() {
                    return this.questions.length - this.unansweredCount;
                },

                get saveLabel() {
                    if (this.saveStatus === 'saving') return 'Menyimpan…';
                    if (this.saveStatus === 'error') return 'Gagal menyimpan';
                    return 'Tersimpan';
                },

                get formattedTime() {
                    const m = Math.floor(this.remaining / 60);
                    const s = this.remaining % 60;
                    return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                },

                typeLabel(tipe) {
                    if (tipe === 'pg') return 'Pilihan ganda';
                    if (tipe === 'essay') return 'Essay';
                    if (tipe === 'video') return 'Upload video';
                    return tipe;
                },

                init() {
                    if (this.violations >= 3) {
                        this.submitExam(true);
                        return;
                    }

                    document.addEventListener('visibilitychange', () => {
                        if (document.hidden) {
                            this.registerViolation();
                        }
                    });

                    this.countdownTimer = setInterval(() => {
                        if (this.remaining > 0) {
                            this.remaining--;
                        }
                        if (this.remaining <= 0) {
                            clearInterval(this.countdownTimer);
                            this.submitExam(true);
                        }
                    }, 1000);
                },

                registerViolation() {
                    if (this.submitting) return;
                    const now = Date.now();
                    if (now - this.lastViolationAt < 500) return;
                    this.lastViolationAt = now;

                    this.violations += 1;
                    localStorage.setItem('exam_violations_' + this.attemptId, String(this.violations));

                    if (this.violations >= 3) {
                        this.showViolationModal = false;
                        this.showSubmitModal = false;
                        this.submitExam(true);
                        return;
                    }

                    this.showViolationModal = true;
                },

                isAnswered(q) {
                    if (q.tipe === 'pg') {
                        return q.opsi_id !== null && q.opsi_id !== undefined;
                    }
                    if (q.tipe === 'video') {
                        return Boolean(q.file_url);
                    }
                    return typeof q.teks === 'string' && q.teks.trim().length > 0;
                },

                goTo(idx, soalId = null) {
                    if (idx >= 0 && idx < this.questions.length) {
                        this.currentIndex = idx;
                    }
                    if (this.viewMode === 'scroll' && soalId) {
                        this.$nextTick(() => {
                            const el = document.getElementById('soal-' + soalId);
                            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        });
                    }
                },

                prev() {
                    this.goTo(this.currentIndex - 1);
                },

                next() {
                    this.goTo(this.currentIndex + 1);
                },

                selectOpsi(q, opsiId) {
                    q.opsi_id = opsiId;
                    this.saveQuestion(q);
                },

                toggleRagu(q) {
                    q.is_ragu = !q.is_ragu;
                    this.saveQuestion(q);
                },

                onEssayInput(q) {
                    this.saveStatus = 'saving';
                    clearTimeout(this.saveTimer);
                    this.saveTimer = setTimeout(() => {
                        this.saveQuestion(q);
                    }, 500);
                },

                uploadVideo(q, event) {
                    const file = event.target.files[0];
                    if (!file) return;

                    const maxBytes = 100 * 1024 * 1024;
                    if (file.size > maxBytes) {
                        this.uploadErrors[q.id] = 'Ukuran video terlalu besar (maksimal 100 MB). Coba kompres atau kurangi resolusi video.';
                        this.saveStatus = 'error';
                        event.target.value = '';
                        return;
                    }

                    this.uploadingId = q.id;
                    this.uploadProgress[q.id] = 0;
                    this.uploadErrors[q.id] = null;
                    this.saveStatus = 'saving';

                    const formData = new FormData();
                    formData.append('soal_id', q.id);
                    formData.append('video', file);

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', config.uploadVideoUrl, true);
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.setRequestHeader('X-CSRF-TOKEN', config.csrfToken);

                    xhr.upload.onprogress = (e) => {
                        if (e.lengthComputable) {
                            this.uploadProgress[q.id] = Math.round((e.loaded / e.total) * 100);
                        }
                    };

                    xhr.onload = () => {
                        this.uploadingId = null;
                        let data = {};
                        try {
                            data = JSON.parse(xhr.responseText || '{}');
                        } catch (e) {}

                        if (xhr.status >= 200 && xhr.status < 300 && data.ok) {
                            this.uploadProgress[q.id] = 100;
                            q.file_url = data.file_url;
                            this.saveStatus = 'saved';
                        } else {
                            this.uploadErrors[q.id] = data.message || 'Gagal mengunggah video.';
                            this.saveStatus = 'error';
                        }
                    };

                    xhr.onerror = () => {
                        this.uploadingId = null;
                        this.uploadErrors[q.id] = 'Koneksi terputus saat mengunggah.';
                        this.saveStatus = 'error';
                    };

                    xhr.send(formData);
                },

                async saveQuestion(q) {
                    this.saveStatus = 'saving';
                    try {
                        const res = await fetch(config.saveUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                soal_id: q.id,
                                opsi_id: q.opsi_id,
                                teks: q.teks,
                                is_ragu: q.is_ragu,
                            }),
                        });

                        if (res.status === 409) {
                            const data = await res.json();
                            if (data.expired) {
                                this.submitExam(true);
                                return;
                            }
                        }

                        if (!res.ok) throw new Error('Save failed');
                        this.saveStatus = 'saved';
                    } catch (e) {
                        this.saveStatus = 'error';
                    }
                },

                async submitExam(isAuto = false) {
                    if (this.submitting) return;
                    this.submitting = true;
                    clearTimeout(this.saveTimer);

                    try {
                        const res = await fetch(config.submitUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({ auto: isAuto }),
                        });
                        const data = await res.json();
                        if (data.redirect) {
                            localStorage.removeItem('exam_violations_' + this.attemptId);
                            window.location.href = data.redirect;
                            return;
                        }
                    } catch (e) {
                        // Fallback reload
                    }
                    window.location.reload();
                },
            };
        }
    </script>
</x-siswa-layout>
