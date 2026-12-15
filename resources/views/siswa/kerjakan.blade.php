<x-siswa-layout>
    <x-slot:title>{{ $attempt->ujian->mataPelajaran->nama }}</x-slot:title>

    <div
        x-data="examApp({
            attemptId: {{ $attempt->id }},
            questions: @js($questions),
            remainingSeconds: {{ $remainingSeconds }},
            saveUrl: @js(route('ujian.simpan', $attempt)),
            submitUrl: @js(route('ujian.submit', $attempt)),
            csrfToken: @js(csrf_token())
        })"
        x-init="init()"
        @keydown.window.arrow-right="if (document.activeElement.tagName !== 'TEXTAREA') next()"
        @keydown.window.arrow-left="if (document.activeElement.tagName !== 'TEXTAREA') prev()"
        class="min-h-screen bg-white pb-24 lg:pb-12"
    >
        {{-- Header tetap 56px --}}
        <header class="sticky top-0 z-30 border-b border-gray-200 bg-white">
            <div class="mx-auto flex h-14 w-full max-w-[1000px] items-center justify-between px-4 sm:px-8">
                <div class="truncate pr-4">
                    <span class="text-[15px] font-semibold text-navy-900">{{ $attempt->ujian->mataPelajaran->nama }}</span>
                    <span class="hidden text-[13px] text-gray-500 sm:inline"> · {{ $attempt->ujian->kelas->nama }}</span>
                </div>

                <div class="flex shrink-0 items-center gap-4">
                    <span
                        x-show="violations > 0"
                        x-cloak
                        class="text-[13px] font-medium tabular-nums text-orange-500"
                        x-text="'Pelanggaran ' + violations + '/3'"
                    ></span>
                    <span class="text-[13px] text-gray-500" x-text="saveLabel"></span>
                    <span
                        class="text-[16px] font-semibold tabular-nums"
                        :class="remaining <= 300 ? 'text-orange-500' : 'text-navy-900'"
                        x-text="formattedTime"
                    ></span>
                </div>
            </div>
        </header>

        {{-- Konten utama + navigator samping --}}
        <div class="mx-auto flex w-full max-w-[1000px] flex-col gap-8 px-4 pt-6 sm:px-8 lg:flex-row lg:items-start lg:pt-8">
            {{-- Kolom soal --}}
            <main class="w-full max-w-exam flex-1">
                <template x-if="currentQuestion">
                    <div>
                        <div class="mb-3 flex items-center justify-between">
                            <p class="text-[13px] tabular-nums text-gray-500">
                                Soal <span x-text="currentIndex + 1"></span> dari <span x-text="questions.length"></span>
                            </p>

                            <button
                                type="button"
                                @click="showMobileNav = true"
                                class="rounded border border-gray-200 bg-white px-3 py-1.5 text-[13px] font-medium text-navy-900 lg:hidden"
                            >
                                Daftar soal
                            </button>
                        </div>

                        <p class="mb-6 whitespace-pre-line text-[17px] leading-[1.7] text-gray-900" x-text="currentQuestion.pertanyaan"></p>

                        {{-- Opsi PG --}}
                        <template x-if="currentQuestion.tipe === 'pg'">
                            <div class="space-y-2">
                                <template x-for="opsi in currentQuestion.opsi" :key="opsi.id">
                                    <button
                                        type="button"
                                        @click="selectOpsi(opsi.id)"
                                        class="flex min-h-[52px] w-full items-start gap-3 rounded border p-3.5 text-left transition duration-150 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                                        :class="currentQuestion.opsi_id === opsi.id
                                            ? 'border-indigo-600 bg-indigo-50'
                                            : 'border-gray-200 bg-white hover:border-indigo-600'"
                                    >
                                        <span
                                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border text-[13px] font-medium transition duration-150"
                                            :class="currentQuestion.opsi_id === opsi.id
                                                ? 'border-indigo-600 bg-indigo-600 text-white'
                                                : 'border-gray-200 text-gray-500'"
                                            x-text="opsi.label"
                                        ></span>
                                        <span class="pt-0.5 text-[15px] leading-[1.6] text-gray-900" x-text="opsi.teks"></span>
                                    </button>
                                </template>
                            </div>
                        </template>

                        {{-- Essay --}}
                        <template x-if="currentQuestion.tipe === 'essay'">
                            <div>
                                <textarea
                                    x-model="currentQuestion.teks"
                                    @input="onEssayInput()"
                                    rows="8"
                                    placeholder="Tulis jawaban Anda di sini..."
                                    class="min-h-[200px] w-full rounded border border-gray-200 bg-white p-3.5 text-[15px] leading-[1.6] text-gray-900 placeholder:text-gray-500 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
                                ></textarea>
                                <p class="mt-1 text-right text-[13px] tabular-nums text-gray-500">
                                    <span x-text="(currentQuestion.teks || '').length"></span> karakter
                                </p>
                            </div>
                        </template>

                        {{-- Ragu-ragu toggle --}}
                        <div class="mt-6">
                            <button
                                type="button"
                                @click="toggleRagu()"
                                class="inline-flex items-center gap-2 text-[14px] font-medium transition duration-150 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                                :class="currentQuestion.is_ragu ? 'text-orange-500' : 'text-gray-500 hover:text-navy-900'"
                            >
                                <span
                                    class="h-2.5 w-2.5 rounded-full border"
                                    :class="currentQuestion.is_ragu ? 'border-orange-500 bg-orange-500' : 'border-gray-500 bg-white'"
                                ></span>
                                <span x-text="currentQuestion.is_ragu ? 'Ditandai ragu-ragu' : 'Tandai ragu-ragu'"></span>
                            </button>
                        </div>

                        {{-- Tombol navigasi desktop --}}
                        <div class="mt-8 hidden items-center justify-between border-t border-gray-200 pt-6 lg:flex">
                            <button
                                type="button"
                                @click="prev()"
                                :disabled="currentIndex === 0"
                                class="h-[44px] rounded border border-gray-200 bg-white px-5 text-[14px] font-medium text-navy-900 transition duration-150 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2 disabled:opacity-40 disabled:hover:bg-white"
                            >
                                Sebelumnya
                            </button>

                            <template x-if="currentIndex < questions.length - 1">
                                <button
                                    type="button"
                                    @click="next()"
                                    class="h-[44px] rounded bg-navy-900 px-6 text-[14px] font-medium text-white transition duration-150 hover:bg-navy-800 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                                >
                                    Selanjutnya
                                </button>
                            </template>

                            <template x-if="currentIndex === questions.length - 1">
                                <button
                                    type="button"
                                    @click="showSubmitModal = true"
                                    class="h-[44px] rounded bg-navy-900 px-6 text-[14px] font-medium text-white transition duration-150 hover:bg-navy-800 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                                >
                                    Selesai
                                </button>
                            </template>
                        </div>
                    </div>
                </template>
            </main>

            {{-- Navigator soal desktop --}}
            <aside class="hidden w-[240px] shrink-0 rounded-lg border border-gray-200 bg-white p-4 lg:block">
                <p class="mb-3 text-[13px] font-medium text-gray-900">Daftar soal</p>
                <div class="grid grid-cols-5 gap-2">
                    <template x-for="(q, idx) in questions" :key="q.id">
                        <button
                            type="button"
                            @click="goTo(idx)"
                            class="relative flex h-9 w-9 items-center justify-center rounded text-[13px] font-medium tabular-nums transition duration-150 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                            :class="[
                                isAnswered(q) ? 'bg-indigo-600 text-white' : 'border border-gray-200 bg-white text-gray-900',
                                currentIndex === idx ? 'ring-2 ring-navy-900 ring-offset-1' : ''
                            ]"
                        >
                            <span x-text="idx + 1"></span>
                            <span
                                x-show="q.is_ragu"
                                class="absolute right-0.5 top-0.5 h-2 w-2 rounded-full bg-orange-500"
                            ></span>
                        </button>
                    </template>
                </div>

                <div class="mt-4 border-t border-gray-200 pt-3">
                    <button
                        type="button"
                        @click="showSubmitModal = true"
                        class="w-full rounded border border-gray-200 bg-white py-2 text-[13px] font-medium text-navy-900 transition duration-150 hover:bg-gray-50"
                    >
                        Kumpulkan ujian
                    </button>
                </div>
            </aside>
        </div>

        {{-- Tombol navigasi mobile menempel di bawah --}}
        <div class="fixed bottom-0 left-0 right-0 z-20 flex items-center justify-between border-t border-gray-200 bg-white px-4 py-3 lg:hidden">
            <button
                type="button"
                @click="prev()"
                :disabled="currentIndex === 0"
                class="h-[44px] rounded border border-gray-200 bg-white px-4 text-[14px] font-medium text-navy-900 disabled:opacity-40"
            >
                Sebelumnya
            </button>

            <template x-if="currentIndex < questions.length - 1">
                <button
                    type="button"
                    @click="next()"
                    class="h-[44px] rounded bg-navy-900 px-5 text-[14px] font-medium text-white"
                >
                    Selanjutnya
                </button>
            </template>

            <template x-if="currentIndex === questions.length - 1">
                <button
                    type="button"
                    @click="showSubmitModal = true"
                    class="h-[44px] rounded bg-navy-900 px-5 text-[14px] font-medium text-white"
                >
                    Selesai
                </button>
            </template>
        </div>

        {{-- Bottom sheet navigator mobile --}}
        <div
            x-show="showMobileNav"
            x-cloak
            class="fixed inset-0 z-40 flex items-end bg-navy-900/40 lg:hidden"
            @click.self="showMobileNav = false"
        >
            <div class="w-full rounded-t-lg bg-white p-5">
                <div class="mb-4 flex items-center justify-between">
                    <p class="text-[15px] font-semibold text-navy-900">Daftar soal</p>
                    <button type="button" @click="showMobileNav = false" class="text-[14px] text-gray-500">Tutup</button>
                </div>
                <div class="grid grid-cols-6 gap-2">
                    <template x-for="(q, idx) in questions" :key="q.id">
                        <button
                            type="button"
                            @click="goTo(idx); showMobileNav = false"
                            class="relative flex h-10 w-full items-center justify-center rounded text-[14px] font-medium tabular-nums"
                            :class="[
                                isAnswered(q) ? 'bg-indigo-600 text-white' : 'border border-gray-200 bg-white text-gray-900',
                                currentIndex === idx ? 'ring-2 ring-navy-900' : ''
                            ]"
                        >
                            <span x-text="idx + 1"></span>
                            <span
                                x-show="q.is_ragu"
                                class="absolute right-1 top-1 h-2 w-2 rounded-full bg-orange-500"
                            ></span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        {{-- Modal peringatan pelanggaran (1/3 dan 2/3) --}}
        <div
            x-show="showViolationModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-navy-900/40 p-4"
        >
            <div class="w-full max-w-[400px] rounded-lg bg-white p-6">
                <div class="mb-3 rounded border border-orange-500 bg-orange-50 px-3 py-2 text-[13px] font-medium text-orange-500">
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
                        class="h-[44px] rounded bg-navy-900 px-5 text-[14px] font-medium text-white transition duration-150 hover:bg-navy-800 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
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
            <div class="w-full max-w-[400px] rounded-lg bg-white p-6">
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
                        class="h-[44px] rounded border border-gray-200 bg-white px-4 text-[14px] font-medium text-navy-900 transition duration-150 hover:bg-gray-50"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitExam()"
                        :disabled="submitting"
                        class="h-[44px] rounded bg-navy-900 px-5 text-[14px] font-medium text-white transition duration-150 hover:bg-navy-800 disabled:opacity-40"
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
                currentIndex: 0,
                remaining: config.remainingSeconds,
                saveStatus: 'saved', // saved | saving | error
                saveTimer: null,
                countdownTimer: null,
                showMobileNav: false,
                showSubmitModal: false,
                showViolationModal: false,
                violations: Number(localStorage.getItem('exam_violations_' + config.attemptId) || 0),
                lastViolationAt: 0,
                submitting: false,

                get currentQuestion() {
                    return this.questions[this.currentIndex] || null;
                },

                get unansweredCount() {
                    return this.questions.filter(q => !this.isAnswered(q)).length;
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

                    window.addEventListener('blur', () => {
                        this.registerViolation();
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
                    return typeof q.teks === 'string' && q.teks.trim().length > 0;
                },

                goTo(idx) {
                    if (idx >= 0 && idx < this.questions.length) {
                        this.currentIndex = idx;
                    }
                },

                prev() {
                    this.goTo(this.currentIndex - 1);
                },

                next() {
                    this.goTo(this.currentIndex + 1);
                },

                selectOpsi(opsiId) {
                    this.currentQuestion.opsi_id = opsiId;
                    this.saveQuestion(this.currentQuestion);
                },

                toggleRagu() {
                    this.currentQuestion.is_ragu = !this.currentQuestion.is_ragu;
                    this.saveQuestion(this.currentQuestion);
                },

                onEssayInput() {
                    const q = this.currentQuestion;
                    this.saveStatus = 'saving';
                    clearTimeout(this.saveTimer);
                    this.saveTimer = setTimeout(() => {
                        this.saveQuestion(q);
                    }, 500);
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
                        // Fallback form post if JSON fails
                    }
                    window.location.reload();
                },
            };
        }
    </script>
</x-siswa-layout>
