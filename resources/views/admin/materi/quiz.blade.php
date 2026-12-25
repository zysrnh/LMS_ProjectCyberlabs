@php
    $initialQuiz = json_decode((string) old('quiz', 'null'), true);
    if (!is_array($initialQuiz) || !array_is_list($initialQuiz)) $initialQuiz = $item->quiz ?? [];
@endphp
<section class="lesson-card space-y-4" x-data="materialQuiz(@js($initialQuiz), @js(route('admin.materi.quiz.import')))"
    x-init="$el.closest('form').addEventListener('submit', e => { if (busy) e.preventDefault() })">
    <input type="hidden" name="quiz" :value="JSON.stringify(rows)" disabled :disabled="false">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-bold">Kuis materi <span class="text-blue-700" x-text="'(' + rows.length + ')'"></span></h2>
        <a href="{{ asset('kuis-materi.docx') }}?v={{ file_exists(public_path('kuis-materi.docx')) ? filemtime(public_path('kuis-materi.docx')) : '1' }}" download class="font-semibold text-blue-700 hover:underline">↓ Unduh template Word</a>
    </div>
    <p class="text-sm text-slate-600">Kuis ini hanya untuk materi ini. Impor DOCX atau tambah soal satu per satu. Maksimal 50 soal dan sekitar 3 MB gambar.</p>
    <fieldset class="quiz-access-options">
        <legend class="font-semibold">Kapan kuis dibuka?</legend>
        @foreach(['after_read' => ['Otomatis setelah selesai', 'Siswa bisa mengerjakan setelah menandai materi selesai.'], 'teacher' => ['Diatur guru', 'Guru membuka kuis untuk kelas kapan saja. Progres membaca tetap dicatat.']] as $value => [$label, $description])
            <label class="quiz-access-option">
                <input type="radio" name="quiz_access" value="{{ $value }}" @checked(old('quiz_access', $item->quiz_access ?? 'after_read') === $value)>
                <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span>
            </label>
        @endforeach
    </fieldset>
    <input hidden type="file" accept=".docx" x-ref="doc" @change="upload($el)">
    <div class="flex flex-wrap gap-2">
        <button type="button" class="lesson-btn primary" :disabled="busy" @click="$refs.doc.click()">Impor Word</button>
        @foreach(['PG'=>'Pilihan ganda','ESAI'=>'Esai','PASANG'=>'Pasangkan gambar'] as $type=>$label)
            <button type="button" class="lesson-btn" :disabled="busy || rows.length >= 50" @click="add('{{ $type }}')">+ {{ $label }}</button>
        @endforeach
    </div>
    <p role="status" class="font-medium" x-show="busy || message" x-text="busy ? 'Memuat…' : message"></p>
    <template x-for="(q,i) in rows" :key="i">
        <div class="space-y-3 rounded-2xl border border-blue-100 p-3 sm:p-5" x-transition>
            <div class="flex items-center justify-between gap-2">
                <strong x-text="(i+1) + '. ' + ({PG:'Pilihan ganda',ESAI:'Esai',PASANG:'Pasangkan gambar'})[q.type]"></strong>
                <button type="button" class="p-2 text-red-700" @click="rows.splice(i,1)">Hapus</button>
            </div>
            <p class="text-slate-600" x-show="q.type==='PASANG'">Tambahkan minimal dua pasang. Pilihan gambar akan diacak.</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <template x-for="(part,j) in q.parts" :key="j">
                    <div x-show="!j || q.type==='PG' || (q.type==='PASANG' && j===1)" :class="!j && q.type!=='PASANG' && 'sm:col-span-2'" class="min-w-0 rounded-xl bg-slate-50 p-3">
                        <label>
                            <span x-text="q.type==='PASANG' ? (j ? 'Gambar pasangan' : 'Gambar soal') : (j ? 'Pilihan '+ 'ABCD'[j-1] : 'Pertanyaan')"></span>
                            <textarea class="lesson-input mt-2 bg-white" :rows="j ? 1 : 2" maxlength="2000" x-model="part.text" placeholder="Tulis teks atau pilih gambar"></textarea>
                        </label>
                        <template x-if="part.image"><img :src="part.image" alt="Pratinjau gambar" class="mb-2 max-h-36 rounded-lg"></template>
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="button" :disabled="busy" class="min-h-10 font-medium text-blue-700" @click="$el.nextElementSibling.click()" x-text="part.image ? 'Ganti gambar' : '+ Gambar'"></button>
                            <input hidden type="file" accept="image/jpeg,image/png,image/webp" @change="upload($el,part)">
                            <button type="button" class="text-red-700" x-show="part.image" @click="part.image=''">Hapus gambar</button>
                            <label x-show="j && q.type==='PG'" class="!mb-0 cursor-pointer"><input type="radio" :name="'key_'+i" :value="'ABCD'[j-1]" x-model="q.key"> Kunci benar</label>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </template>
</section>
