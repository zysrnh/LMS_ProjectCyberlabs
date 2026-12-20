@props(['pages'])
@if ($pages->hasPages())
    <nav class="admin-pagination" data-page-name="{{ $pages->getPageName() }}" aria-label="Navigasi halaman">
        <span>{{ $pages->firstItem() }}–{{ $pages->lastItem() }} dari {{ $pages->total() }} data</span>
        <div class="flex items-center gap-1">
            @if ($pages->onFirstPage())
                <span aria-disabled="true"><x-admin-icon name="next" class="h-4 w-4 rotate-180"/></span>
            @else
                <a href="{{ $pages->previousPageUrl() }}" aria-label="Halaman sebelumnya"><x-admin-icon name="next" class="h-4 w-4 rotate-180"/></a>
            @endif
            @php($start = max(1, min($pages->currentPage() - 1, $pages->lastPage() - 2)))
            @foreach (range($start, min($start + 2, $pages->lastPage())) as $number)
                @if ($pages->currentPage() === $number)
                    <span aria-current="page">{{ $number }}</span>
                @else
                    <a href="{{ $pages->url($number) }}" aria-label="Halaman {{ $number }}">{{ $number }}</a>
                @endif
            @endforeach
            @if ($pages->hasMorePages())
                <a href="{{ $pages->nextPageUrl() }}" aria-label="Halaman berikutnya"><x-admin-icon name="next" class="h-4 w-4"/></a>
            @else
                <span aria-disabled="true"><x-admin-icon name="next" class="h-4 w-4"/></span>
            @endif
        </div>
    </nav>
@endif
