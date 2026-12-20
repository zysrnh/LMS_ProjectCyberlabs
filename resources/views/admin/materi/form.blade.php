<x-admin-layout>
    <x-slot:title>Materi</x-slot:title>
    <form class="lesson-space space-y-4 material-wizard" method="post" enctype="multipart/form-data" novalidate
          x-data="{
              step: @js($errors->hasAny(['quiz']) ? 3 : ($errors->hasAny(['title','body','youtube','uploads','uploads.*','cover']) ? 2 : 1)),
              section: 'text',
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
          action="{{ $item->exists ? route('admin.materi.update',$item) : route('admin.materi.store') }}">
        @csrf
        @if($item->exists) @method('PUT') @endif
        <div class="flex items-center gap-3">
            <a class="lesson-btn !px-3" href="{{ $item->exists ? route('admin.materi.show',$item) : route('admin.materi.index') }}" aria-label="Kembali"><x-admin-icon name="next" class="rotate-180"/></a>
            <h1 class="text-2xl font-bold">{{ $item->exists ? 'Edit materi' : 'Tambah materi' }}</h1>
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
                    <span class="wizard-number">{{ $number }}</span><span>{{ $label }}</span>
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
                <h2 class="text-lg font-semibold" tabindex="-1" x-ref="heading2">Isi materi</h2>
                <p class="text-slate-500">Isi setidaknya satu dari teks, video YouTube, atau lampiran.</p>
            </div>
            <div class="material-tabs" role="group" aria-label="Jenis isi materi">
                @foreach(['text' => 'Teks', 'video' => 'Video', 'cover' => 'Sampul', 'files' => 'Lampiran'] as $key => $label)
                    <button type="button" :class="{ 'is-active': section === '{{ $key }}' }" :aria-pressed="section === '{{ $key }}'" @click="section = '{{ $key }}'">{{ $label }}</button>
                @endforeach
            </div>
            <div x-show="section === 'text'" class="space-y-3">
                <label for="title">Judul materi</label>
                <input class="lesson-input" required name="title" maxlength="180" id="title" placeholder="Contoh, Membaca diagram batang" value="{{ old('title',$item->title) }}">
            </div>
            <div x-show="section === 'text'">
                <label for="body">Teks materi</label>
                <textarea class="lesson-input material-body-input" name="body" rows="4" id="body" maxlength="100000" placeholder="Tulis penjelasan atau petunjuk belajar di sini">{{ old('body',$item->body) }}</textarea>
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
            <h2 class="sr-only" tabindex="-1" x-ref="heading3">Kuis dan simpan</h2>
            @include('admin.materi.quiz')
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
