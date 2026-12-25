@props(['row', 'admin' => false])
@php
    $progress = $admin ? null : $row->progress->first();
    $percent = $progress?->pages ? floor(100 * $progress->visits_count / $progress->pages) : null;
    $excerpt = $row->bodyExcerpt(100);
    $description = $excerpt !== '' ? $excerpt : ($row->youtube_id ? 'Video pembelajaran' : 'Lampiran materi');
@endphp
<div class="book-stage">
    <x-material-cover :row="$row" :admin="$admin"/>
</div>
<div class="book-caption">
    <p class="line-clamp-2 text-xs font-medium text-blue-700">{{ $row->chapter }} @if($row->subchapter) · {{ $row->subchapter }} @endif</p>
    <h3 class="line-clamp-2">{{ $row->title }}</h3>
    <p class="line-clamp-2 text-xs leading-relaxed text-slate-600 sm:text-sm">{{ $description }}</p>
</div>
<div class="book-info">
    @if($admin)
        <span>
            @unless($row->published_at)<span class="font-medium text-amber-800">Draf</span>@endunless
            @if($row->files){{ count($row->files) }} file @endif
        </span>
    @elseif($percent !== null)
        <div class="min-w-0 flex-1 pr-1">
            <span>{{ $progress->completed_at ? 'Selesai' : $percent.'%' }}</span>
            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-blue-50"><div class="h-full rounded-full bg-blue-600" style="width: {{ $percent }}%"></div></div>
        </div>
    @else
        <span>{{ $progress?->status() ?? 'Belum dibuka' }}</span>
    @endif
    <span class="book-link">Detail <span aria-hidden="true">→</span></span>
</div>
