<x-admin-layout>
    <x-slot:title>Materi</x-slot:title>
    @php
        $assignmentDue = old('assignment_due_at', $item->assignment_due_at?->copy()->timezone('Asia/Jakarta')->format('Y-m-d\\TH:i'));
        $assignmentDueDate = is_string($assignmentDue) ? substr($assignmentDue, 0, 10) : '';
        $nowForDueTime = now('Asia/Jakarta');
        $defaultDueTime = $nowForDueTime->copy()->minute($nowForDueTime->minute < 30 ? 30 : 0)->second(0);
        if ($nowForDueTime->minute >= 30) {
            $defaultDueTime->addHour();
        }
        $defaultDueTime = $defaultDueTime->format('H:i');
        $assignmentDueTime = is_string($assignmentDue) && substr($assignmentDue, 11, 5) !== '' ? substr($assignmentDue, 11, 5) : $defaultDueTime;
        $assignmentCalendarMax = now('Asia/Jakarta')->addYears(5)->toDateString();
        $assignmentTimeOptions = collect(range(0, 23))->flatMap(fn ($hour) => collect([0, 30])->map(fn ($minute) => [
            'value' => sprintf('%02d:%02d', $hour, $minute),
            'label' => sprintf('%02d:%02d WIB', $hour, $minute),
        ]))->values()->all();
        $initialEditorBody = app(\App\Services\MaterialHtmlSanitizer::class)->toEditorHtml(old('body', $item->body));
        $initialSection = $errors->hasAny(['uploads', 'uploads.*']) ? 'files'
            : ($errors->has('youtube') ? 'video'
            : ($errors->has('cover') ? 'cover'
            : ($item->exists && $initialEditorBody === '' && !empty($attachments ?? []) ? 'files' : 'text')));
    @endphp
    <form class="lesson-space space-y-4 pb-24 lg:pb-6 material-wizard" method="post" enctype="multipart/form-data" novalidate
          x-data="{
              step: @js($errors->hasAny(['quiz']) ? 3 : ($errors->hasAny(['title','body','assignment_instructions','youtube','uploads','uploads.*','cover']) ? 2 : 1)),
              section: @js($initialSection),
              materialType: @js(old('material_type', $item->material_type ?? 'materi')),
              editorFilled: @js($initialEditorBody !== ''),
              attachmentCount: @js(count($attachments ?? [])),
              go(next) {
                  if (next > this.step) {
                      const panel = this.$refs['panel' + this.step];
                      for (const field of panel.querySelectorAll('input, textarea, select')) {
                          if (field.willValidate && !field.validity.valid) {
                              if (field.offsetParent === null) {
                                  field.dispatchEvent(new CustomEvent('show-material-field', {bubbles:true}));
                                  this.$nextTick(() => field.reportValidity());
                              } else field.reportValidity();
                              return;
                          }
                      }
                  }
                  this.step = next;
                  this.$nextTick(() => this.$refs['heading' + next]?.focus({preventScroll: true}));
              },
              submit(event) {
                  if (this.step < 3) { event.preventDefault(); this.go(this.step + 1); }
              }
          }" @submit="submit($event)"
          @material-editor-updated.window="editorFilled = $event.detail.filled"
          @material-attachments-updated.window="attachmentCount = $event.detail.count"
          action="{{ $item->exists ? route('admin.materi.update',$item) : route('admin.materi.store') }}">
        @csrf
        @if($item->exists) @method('PUT') @endif
        <div class="flex items-center gap-3">
            <a class="lesson-btn !px-3" :href="materialType === 'lkpd' ? @js(route('admin.penugasan.index')) : @js(route('admin.materi.index'))" aria-label="Kembali"><x-admin-icon name="next" class="rotate-180"/></a>
            <h1 class="text-2xl font-bold" x-text="$el.dataset.exists === '1' ? (materialType === 'lkpd' ? 'Edit tugas' : 'Edit materi') : (materialType === 'lkpd' ? 'Tambah tugas' : 'Tambah materi')" data-exists="{{ $item->exists ? '1' : '0' }}">{{ $item->exists ? ($item->material_type === 'lkpd' ? 'Edit tugas' : 'Edit materi') : ($item->material_type === 'lkpd' ? 'Tambah tugas' : 'Tambah materi') }}</h1>
        </div>
        @if($errors->any())
            <ul role="alert" class="rounded-xl bg-red-50 p-4 text-red-700">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        <nav class="wizard-steps" aria-label="Langkah pengisian materi">
            @foreach([1 => 'Kelas dan bab', 2 => 'Isi materi', 3 => 'Kuis dan simpan'] as $number => $label)
                <button type="button" class="wizard-step" :class="{ 'is-current': step === {{ $number }}, 'is-done': step > {{ $number }} }"
                        :aria-current="step === {{ $number }} ? 'step' : null"
                        :disabled="step < {{ $number }}" @click="go({{ $number }})">
                    <span class="wizard-number">{{ $number }}</span><span>{{ in_array($number, [2, 3], true) ? '' : $label }}<span x-show="{{ $number }} === 2" x-text="materialType === 'lkpd' ? 'Isi tugas' : 'Isi materi'"></span><span x-show="{{ $number }} === 3" x-text="materialType === 'lkpd' ? 'Simpan tugas' : 'Kuis dan simpan'"></span></span>
                </button>
            @endforeach
        </nav>
        <section class="lesson-card space-y-4 wizard-panel" x-show="step === 1" x-ref="panel1">
            <h2 class="text-lg font-semibold" tabindex="-1" x-ref="heading1">Kelas dan bab</h2>
            @include('admin.materi.fields')
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="chapter">Bab</label>
                    <input class="lesson-input" required maxlength="120" name="chapter" id="chapter" placeholder="Contoh, Bab 1 – Statistika" value="{{ old('chapter',$item->chapter) }}">
                </div>
                <div>
                    <label for="subchapter">Subbab <span class="text-slate-500">(opsional)</span></label>
                    <input class="lesson-input" maxlength="120" name="subchapter" id="subchapter" placeholder="Contoh, 1.1 Penyajian data" value="{{ old('subchapter',$item->subchapter) }}">
                </div>
            </div>
        </section>
        <section class="lesson-card space-y-4 wizard-panel" x-show="step === 2" x-ref="panel2"
                 @show-material-field="section = 'text'">
            <div>
                <h2 class="text-lg font-semibold" tabindex="-1" x-ref="heading2" x-text="materialType === 'lkpd' ? 'Isi tugas' : 'Isi materi'"></h2>
                <p class="text-slate-500" x-text="materialType === 'lkpd' ? 'Tulis instruksi tugas dan tambahkan lampiran jika diperlukan.' : 'Tulis langsung di Editor ala Word, unggah PDF/dokumen, atau kombinasikan keduanya.'"></p>
            </div>
            <div class="space-y-3">
                <div>
                    <label for="title" x-text="materialType === 'lkpd' ? 'Judul tugas' : 'Judul materi'">Judul materi</label>
                    <input class="lesson-input" required name="title" maxlength="180" id="title" placeholder="Contoh, Membaca diagram batang" value="{{ old('title',$item->title) }}">
                </div>
                <div class="grid gap-3 rounded-2xl border border-blue-100 bg-blue-50/40 p-4 sm:grid-cols-3">
                    <div>
                        <label for="material_type">Jenis</label>
                        <x-custom-select
                            name="material_type"
                            id="material_type"
                            model-expr="materialType"
                            :value="old('material_type', $item->material_type ?? 'materi')"
                            :options="[
                                ['value' => 'materi', 'label' => 'Materi belajar'],
                                ['value' => 'lkpd', 'label' => 'Tugas'],
                            ]"
                            :searchable="false"
                        />
                    </div>
                    <div class="sm:col-span-2 flex items-center" x-show="materialType === 'lkpd'">
                        <p class="text-sm text-slate-600">Tugas menambahkan pengumpulan jawaban siswa dan penilaian guru pada materi ini.</p>
                    </div>
                    <div class="sm:col-span-2 flex flex-wrap items-center gap-2 text-xs text-slate-600" x-show="materialType !== 'lkpd'">
                        <span class="rounded-lg border border-blue-200 bg-white px-2.5 py-1 font-medium text-blue-800" x-show="editorFilled">✓ Editor Word terisi</span>
                        <span class="rounded-lg border border-blue-200 bg-white px-2.5 py-1 font-medium text-blue-800" x-show="attachmentCount > 0" x-text="`✓ ${attachmentCount} file lampiran`"></span>
                        <span x-show="!editorFilled && attachmentCount === 0">Pilih metode isi materi di bawah ini (Editor Word, Upload PDF, atau keduanya).</span>
                    </div>
                </div>
            </div>
            <div x-show="materialType !== 'lkpd'" class="grid gap-2.5 sm:grid-cols-2">
                <button type="button" @click="section = 'text'" class="flex items-start gap-3 rounded-xl border p-3.5 text-left transition"
                    :class="section === 'text' ? 'border-[#1860C3] bg-[#EEF5FF]' : 'border-[#DCE6F5] bg-white hover:border-[#8AB4EA]'">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg" :class="section === 'text' ? 'bg-[#1860C3] text-white' : 'bg-slate-100 text-slate-600'">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </span>
                    <span class="min-w-0">
                        <strong class="block text-sm text-[#192957]">Full Editor Materi (ala Word)</strong>
                        <span class="block text-xs text-slate-600">Tulis banyak subbab, tabel, rumus, kotak catatan & sisip gambar.</span>
                    </span>
                </button>
                <button type="button" @click="section = 'files'" class="flex items-start gap-3 rounded-xl border p-3.5 text-left transition"
                    :class="section === 'files' ? 'border-[#1860C3] bg-[#EEF5FF]' : 'border-[#DCE6F5] bg-white hover:border-[#8AB4EA]'">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg" :class="section === 'files' ? 'bg-[#1860C3] text-white' : 'bg-slate-100 text-slate-600'">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M12 18v-6M9 15l3-3 3 3"/></svg>
                    </span>
                    <span class="min-w-0">
                        <strong class="block text-sm text-[#192957]">Upload PDF / Dokumen</strong>
                        <span class="block text-xs text-slate-600">Unggah modul PDF siap baca dengan pelacakan halaman otomatis.</span>
                    </span>
                </button>
            </div>
            <div class="material-tabs" role="group" aria-label="Jenis isi materi">
                @foreach(['text' => 'Editor Word', 'files' => 'Upload PDF & Lampiran', 'video' => 'Video YouTube', 'cover' => 'Sampul'] as $key => $label)
                    <button type="button" :class="{ 'is-active': section === '{{ $key }}' }" :aria-pressed="section === '{{ $key }}'" @click="section = '{{ $key }}'">{{ $label }}</button>
                @endforeach
            </div>
            <div x-show="section === 'text'" class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="body" class="!mb-0" x-text="materialType === 'lkpd' ? 'Catatan tambahan materi (opsional)' : 'Isi materi (Editor ala Word)'">Isi materi</label>
                    <span class="text-xs text-slate-500">Mendukung banyak subbab dalam 1 materi · aman tanpa perlu upload PDF</span>
                </div>
                <x-material-editor name="body" id="body" :value="$initialEditorBody" />
            </div>
            <div x-show="materialType === 'lkpd'" class="space-y-3 rounded-2xl border border-amber-100 bg-amber-50/40 p-4">
                <h3 class="font-semibold">Pengaturan tugas</h3>
                <div>
                    <label for="assignment_instructions">Instruksi tugas</label>
                    <textarea class="lesson-input" required x-bind:required="materialType === 'lkpd'" name="assignment_instructions" id="assignment_instructions" rows="4" maxlength="100000" placeholder="Jelaskan tugas yang harus dikerjakan siswa">{{ old('assignment_instructions', $item->assignment_instructions) }}</textarea>
                </div>
                <div class="grid gap-3 sm:grid-cols-2" x-data="{ dueDate: @js($assignmentDueDate), dueTime: @js($assignmentDueTime) }">
                    <div>
                        <label for="assignment_due_at">Batas pengumpulan <span class="text-slate-500">(opsional)</span></label>
                        <input type="hidden" name="assignment_due_at" id="assignment_due_at" :value="dueDate && dueTime ? `${dueDate}T${dueTime}` : ''">
                        <x-admin-calendar name="assignment_due_date_ui" label="Batas pengumpulan" :max="$assignmentCalendarMax" :value="$assignmentDueDate" @date-selected="dueDate = $event.detail" />
                    </div>
                    <div>
                        <label for="assignment_due_time">Jam pengumpulan <span class="text-slate-500">(opsional)</span></label>
                        <x-custom-select name="assignment_due_time_ui" id="assignment_due_time" model-expr="dueTime" placeholder="Pilih jam" :value="$assignmentDueTime" :options="$assignmentTimeOptions" :searchable="false" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="assignment_max_score">Nilai maksimal</label>
                        <input class="lesson-input" type="number" min="1" max="1000" name="assignment_max_score" id="assignment_max_score" value="{{ old('assignment_max_score', $item->assignment_max_score ?? 100) }}">
                    </div>
                </div>
            </div>
            <div x-show="section === 'video'">
                <label for="youtube">Tautan YouTube</label>
                <input class="lesson-input" type="url" name="youtube" id="youtube" placeholder="https://youtu.be/…" value="{{ old('youtube',$item->youtube_id ? 'https://youtu.be/'.$item->youtube_id : '') }}">
            </div>
            <div x-show="section === 'cover'" x-data="{ preview: '', removed: false, hasCover: @js((bool)$item->cover) }" class="flex flex-wrap items-center gap-4 rounded-2xl border border-blue-100 p-4">
                <div class="grid h-28 w-20 shrink-0 place-items-center overflow-hidden rounded-lg bg-blue-50 text-blue-600">
                    <img x-cloak x-show="!removed && (preview || $el.dataset.original)" class="h-full w-full object-cover" alt="Pratinjau sampul"
                         data-original="{{ $item->cover ? route('admin.materi.file',[$item,'cover']) : '' }}" :src="preview || $el.dataset.original || null">
                    <x-admin-icon name="paket" x-show="removed || (!preview && !hasCover)" class="h-8 w-8"/>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="font-semibold">Sampul materi <span class="font-normal text-slate-500">(opsional)</span></h3>
                    <p class="mb-2 text-xs text-slate-500">JPG, PNG, atau WebP hingga 2 MB. Disarankan potret 5 × 7.</p>
                    <input type="hidden" name="remove_cover" :value="removed ? 1 : 0">
                    <input class="hidden" type="file" name="cover" x-ref="cover" accept="image/jpeg,image/png,image/webp"
                        @change="if ($el.files.length) { URL.revokeObjectURL(preview); preview = URL.createObjectURL($el.files[0]); removed = false }">
                    <button type="button" class="lesson-btn" @click="$refs.cover.click()" x-text="!removed && (preview || hasCover) ? 'Ganti sampul' : 'Pilih sampul'">Pilih sampul</button>
                    <button type="button" x-cloak x-show="!removed && (preview || hasCover)" class="p-2 text-red-600"
                        @click="URL.revokeObjectURL(preview); preview = ''; removed = true; $refs.cover.value = ''">Hapus sampul</button>
                </div>
            </div>
            <div x-show="section === 'files'">
                @include('admin.materi.attachments')
            </div>
        </section>
        <div class="wizard-panel" x-show="step === 3" x-ref="panel3">
            <h2 class="sr-only" tabindex="-1" x-ref="heading3" x-text="materialType === 'lkpd' ? 'Simpan tugas' : 'Kuis dan simpan'"></h2>
            <div x-show="materialType === 'lkpd'" class="lesson-card space-y-2">
                <h3 class="text-lg font-semibold">Tugas siap disimpan</h3>
                <p class="text-slate-600">Siswa akan mengunggah jawaban dari halaman materi. Setelah diterbitkan, pengumpulan dan penilaian tersedia untuk guru.</p>
            </div>
            <div x-show="materialType !== 'lkpd'">
                @include('admin.materi.quiz')
            </div>
        </div>
        <div class="wizard-actions">
            <button type="button" class="lesson-btn" x-show="step > 1" @click="go(step - 1)">Kembali</button>
            <span class="wizard-counter" x-text="'Langkah ' + step + ' dari 3'"></span>
            <button type="button" class="lesson-btn primary ml-auto" x-show="step < 3" @click="go(step + 1)">Lanjut <x-admin-icon name="next"/></button>
            <div class="ml-auto flex flex-wrap gap-2" x-show="step === 3">
                <button class="lesson-btn" name="status" value="draft">{{ $item->published_at ? 'Kembalikan ke draf' : 'Simpan draf' }}</button>
                <button class="lesson-btn primary" name="status" value="published">{{ $item->published_at ? 'Simpan perubahan' : 'Terbitkan' }}</button>
            </div>
        </div>
    </form>
</x-admin-layout>
