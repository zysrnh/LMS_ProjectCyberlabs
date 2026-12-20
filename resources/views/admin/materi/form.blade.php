<x-admin-layout>
    <x-slot:title>Materi</x-slot:title>
    <form class="lesson-space space-y-5" method="post" enctype="multipart/form-data"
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
        <section class="lesson-card space-y-4">
            <h2 class="text-lg font-semibold">Kelas dan bab</h2>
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
        <section class="lesson-card space-y-4">
            <div>
                <h2 class="text-lg font-semibold">Isi materi</h2>
                <p class="text-slate-500">Isi setidaknya satu dari teks, video YouTube, atau lampiran.</p>
            </div>
            <div>
                <label for="title">Judul materi</label>
                <input class="lesson-input" required name="title" maxlength="180" id="title" placeholder="Contoh, Membaca diagram batang" value="{{ old('title',$item->title) }}">
            </div>
            <div>
                <label for="body">Teks materi</label>
                <textarea class="lesson-input" name="body" rows="6" id="body" maxlength="100000" placeholder="Tulis penjelasan atau petunjuk belajar di sini">{{ old('body',$item->body) }}</textarea>
            </div>
            <div>
                <label for="youtube">Tautan YouTube</label>
                <input class="lesson-input" type="url" name="youtube" id="youtube" placeholder="https://youtu.be/…" value="{{ old('youtube',$item->youtube_id ? 'https://youtu.be/'.$item->youtube_id : '') }}">
            </div>
            <div x-data="{ preview: '', removed: false }" class="flex flex-wrap items-center gap-4 rounded-2xl border border-blue-100 p-4">
                <div class="grid h-28 w-20 shrink-0 place-items-center overflow-hidden rounded-lg bg-blue-50 text-blue-600">
                    <img x-cloak x-show="!removed && (preview || $el.dataset.original)" class="h-full w-full object-cover" alt="Pratinjau sampul"
                         data-original="{{ $item->cover ? route('admin.materi.file',[$item,'cover']) : '' }}" :src="preview || $el.dataset.original || null">
                    <x-admin-icon name="paket" x-show="removed || (!preview && !@js((bool)$item->cover))" class="h-8 w-8"/>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="font-semibold">Sampul materi <span class="font-normal text-slate-500">(opsional)</span></h3>
                    <p class="mb-2 text-xs text-slate-500">JPG, PNG, atau WebP hingga 2 MB. Disarankan potret 5 × 7.</p>
                    <input type="hidden" name="remove_cover" :value="removed ? 1 : 0">
                    <input class="hidden" type="file" name="cover" x-ref="cover" accept="image/jpeg,image/png,image/webp"
                        @change="if ($el.files.length) { URL.revokeObjectURL(preview); preview = URL.createObjectURL($el.files[0]); removed = false }">
                    <button type="button" class="lesson-btn" @click="$refs.cover.click()" x-text="!removed && (preview || @js((bool)$item->cover)) ? 'Ganti sampul' : 'Pilih sampul'">Pilih sampul</button>
                    <button type="button" x-cloak x-show="!removed && (preview || @js((bool)$item->cover))" class="p-2 text-red-600"
                        @click="URL.revokeObjectURL(preview); preview = ''; removed = true; $refs.cover.value = ''">Hapus sampul</button>
                </div>
            </div>
            <div x-data="{ names: [] }">
                <label for="uploads" class="cursor-pointer rounded-xl border border-dashed border-blue-300 bg-blue-50/50 px-4 py-5 text-center text-blue-700 transition hover:bg-blue-50 focus-within:ring-2">
                    + Pilih lampiran
                    <input class="sr-only" type="file" multiple name="uploads[]" id="uploads" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.ppt,.pptx,.xls,.xlsx" @change="names = Array.from($el.files, file => file.name)">
                    <span class="mt-1 block text-xs font-normal text-slate-500">PDF, JPG, PNG, WebP, Word, Excel, PowerPoint · Maks. 8 file, 10 MB per file</span>
                </label>
                <p class="break-words text-blue-700" x-text="names.join(' · ')" aria-live="polite"></p>
                @foreach($item->files ?? [] as $id => $file)
                    <label class="break-words pt-2"><input type="checkbox" class="mr-2 rounded text-red-600" name="remove[]" value="{{ $id }}"> Hapus {{ $file['name'] }}</label>
                @endforeach
            </div>
        </section>
        <div class="flex flex-wrap justify-end gap-3">
            <button class="lesson-btn" name="status" value="draft">{{ $item->published_at ? 'Kembalikan ke draf' : 'Simpan draf' }}</button>
            <button class="lesson-btn primary" name="status" value="published">{{ $item->published_at ? 'Simpan perubahan' : 'Terbitkan' }}</button>
        </div>
    </form>
</x-admin-layout>
