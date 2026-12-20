<x-admin-layout>
    <x-slot:title>Pratinjau materi</x-slot:title>
    <div class="lesson-space space-y-5 break-words">
        <div class="flex flex-wrap items-center gap-3">
            <a class="mr-auto flex items-center gap-2 font-medium text-blue-700 transition hover:-translate-x-1" href="{{ route('admin.materi.index') }}"><x-admin-icon name="next" class="rotate-180"/> Semua materi</a>
            @unless(auth()->user()->isPengawas())
                <div x-data="{confirming: false}" @keydown.escape="confirming = false">
                    <button class="p-2 font-medium text-red-600 hover:underline" @click="confirming = !confirming">Hapus</button>
                    <form class="mt-2 rounded-xl bg-red-50 p-3 text-red-800" x-cloak x-transition x-show="confirming" action="{{ route('admin.materi.destroy',$item) }}" method="post">
                        @csrf @method('DELETE')
                        <p>Hapus materi dan semua lampirannya?</p>
                        <button type="button" class="mr-3 py-2" @click="confirming = false">Batal</button>
                        <button class="font-bold">Ya, hapus</button>
                    </form>
                </div>
                <a class="lesson-btn primary" href="{{ route('admin.materi.edit',$item) }}">Edit materi</a>
            @endunless
        </div>
        <article class="lesson-card flow-root">
            @if($item->cover)
                <img class="float-right mb-3 ml-4 w-20 rounded-xl shadow-sm sm:w-32" alt="Sampul materi" src="{{ route('admin.materi.file',[$item,'cover']) }}">
            @endif
            <div class="flex flex-wrap items-center gap-3 font-medium text-blue-700">
                <span>{{ $item->kelas->paket->nama }} · {{ $item->kelas->nama }} · {{ $item->subject->nama }}</span>
                <span class="rounded-full px-3 py-1 text-xs {{ $item->published_at ? 'bg-teal-50 text-teal-700' : 'bg-amber-50 text-amber-800' }}">{{ $item->published_at ? 'Terbit' : 'Draf' }}</span>
            </div>
            <p class="mt-4 text-slate-500">{{ $item->chapter }} @if($item->subchapter) · {{ $item->subchapter }} @endif</p>
            <h1 class="mt-1 text-2xl font-bold">{{ $item->title }}</h1>
            @if($item->body !== null)<p class="mt-5 max-w-3xl whitespace-pre-wrap text-base leading-7 text-slate-700">{{ $item->body }}</p>@endif
            @if($item->youtube_id)
                <iframe class="mt-6 aspect-video w-full max-w-3xl rounded-2xl" title="{{ $item->title }}" src="https://www.youtube-nocookie.com/embed/{{ $item->youtube_id }}" allowfullscreen></iframe>
            @endif
            @if($item->files)
                <h2 class="mb-3 mt-6 border-t border-blue-100 pt-4 text-lg font-semibold">Lampiran</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach($item->files as $id => $file)
                        @php($url = route('admin.materi.file', [$item,$id]))
                        <a href="{{ $url }}" class="min-w-0 rounded-xl border border-blue-100 p-4 font-medium text-blue-700 transition hover:bg-blue-50">
                            @if(str_starts_with($file['type'],'image/'))
                                <img src="{{ $url }}" alt="" class="mb-3 max-h-64 rounded-lg object-contain">
                            @else
                                <span aria-hidden="true">↓ </span>
                            @endif
                            {{ $file['name'] }}
                        </a>
                    @endforeach
                </div>
            @endif
        </article>
        @if($report)
            @include('admin.materi.progress', $report)
        @endif
    </div>
</x-admin-layout>
