<x-siswa-dashboard :siswa="$siswa" :title="__('ui.learning_materials')" :exams-open="$examsOpen">
    @php
        $catalog = $lessons->map(fn ($row) => [
            'id' => $row->id,
            'subject' => (string) $row->mata_pelajaran_id,
            'text' => implode(' ', [$row->subject->nama, $row->chapter, $row->subchapter, $row->title]),
            'state' => $row->progress->first()?->completed_at ? 'done' : ($row->progress->isEmpty() ? 'new' : 'reading'),
        ]);
        $subjects = $lessons->unique('mata_pelajaran_id')->map(fn ($row) => ['value'=>$row->mata_pelajaran_id,'label'=>$row->subject->nama])->values()->all();
    @endphp
    <div class="lesson-space space-y-6" x-data="{
        keyword: '', subjectId: '', bookState: '', catalog: @js($catalog),
        get results() {
            return this.catalog.filter(book => (!this.subjectId || this.subjectId === book.subject)
                && (!this.bookState || this.bookState === book.state)
                && book.text.toLowerCase().includes(this.keyword.toLowerCase().trim()));
        },
        resetBooks() { this.keyword = this.subjectId = this.bookState = '' }
    }">
        <header>
            <h1 class="text-2xl font-bold">{{ __('ui.learning_materials') }}</h1>
            <p class="mt-1 text-slate-500">{{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}</p>
        </header>
        <x-material-stats :stats="[
            [__('ui.total_materials'), $catalog->count(), 'paket', 'bg-blue-50 text-blue-700'],
            [__('ui.not_opened'), $catalog->where('state','new')->count(), 'materi', 'bg-slate-100 text-slate-600'],
            [__('ui.reading'), $catalog->where('state','reading')->count(), 'clock', 'bg-amber-50 text-amber-700'],
            [__('ui.completed'), $catalog->where('state','done')->count(), 'checked', 'bg-teal-50 text-teal-700'],
        ]"/>
        @if($lessons->isNotEmpty())
            <div class="grid grid-cols-2 items-center gap-2 md:grid-cols-[minmax(0,1fr)_190px_175px_auto] md:gap-3">
                <div class="relative col-span-2 md:col-span-1">
                    <x-admin-icon name="search" class="absolute left-3 top-3 text-slate-400"/>
                    <input type="search" class="lesson-input !pl-10" placeholder="{{ __('ui.search_materials') }}" aria-label="{{ __('ui.search_materials') }}" x-model="keyword">
                </div>
                <x-custom-select name="subject_filter" model-expr="subjectId" :placeholder="__('ui.all_subjects')" :options="array_merge([['value'=>'','label'=>__('ui.all_subjects')]],$subjects)"/>
                <x-custom-select name="progress_filter" model-expr="bookState" :placeholder="__('ui.all_statuses')" :options="[['value'=>'','label'=>__('ui.all_statuses')],['value'=>'new','label'=>__('ui.not_opened')],['value'=>'reading','label'=>__('ui.reading')],['value'=>'done','label'=>__('ui.completed')]]"/>
                <button type="button" @click="resetBooks()" :disabled="!keyword && !bookState && !subjectId" class="col-span-2 justify-self-end px-1 py-2 text-sm font-medium text-blue-700 transition hover:text-blue-900 disabled:text-slate-400 md:col-span-1">{{ __('ui.reset') }}</button>
            </div>
            <div x-cloak x-show="!results.length" role="status" class="lesson-card text-center">{{ __('ui.materials_not_found') }}</div>
        @endif
        @forelse($lessons->groupBy('mata_pelajaran_id') as $group)
            <section class="break-words" x-show="results.some(book => book.subject === '{{ $group->first()->mata_pelajaran_id }}')">
                <h2 class="mb-3 flex items-center gap-2 text-lg font-bold"><x-admin-icon name="paket" class="text-blue-600"/>{{ $group->first()->subject->nama }}</h2>
                <div class="book-shelf">
                    @foreach($group as $row)
                        <a href="{{ route('student.materials.show',$row) }}" class="book-card group" x-transition.opacity.duration.150ms x-show="results.some(book => book.id === {{ $row->id }})">
                            <x-material-card :row="$row"/>
                        </a>
                    @endforeach
                </div>
            </section>
        @empty
            <p class="lesson-card">{{ __('ui.no_materials') }}</p>
        @endforelse
    </div>
</x-siswa-dashboard>
