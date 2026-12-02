@if ($paginator->hasPages())
    @php
        $start = max(1, $paginator->currentPage() - 2);
        $end = min($paginator->lastPage(), $paginator->currentPage() + 2);
    @endphp
    <nav class="pager" aria-label="Pagination">
        <span class="pg-info">
            Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
        </span>
        <div class="pg-links">
            @if ($paginator->onFirstPage())
                <span class="btn bo bs is-disabled" aria-disabled="true">Prev</span>
            @else
                <a class="btn bo bs" href="{{ $paginator->previousPageUrl() }}" rel="prev">Prev</a>
            @endif

            @if ($start > 1)
                <a class="pg-n" href="{{ $paginator->url(1) }}">1</a>
                @if ($start > 2)<span class="pg-gap" aria-hidden="true">…</span>@endif
            @endif

            @foreach ($paginator->getUrlRange($start, $end) as $page => $url)
                @if ($page === $paginator->currentPage())
                    <span class="pg-n on" aria-current="page">{{ $page }}</span>
                @else
                    <a class="pg-n" href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach

            @if ($end < $paginator->lastPage())
                @if ($end < $paginator->lastPage() - 1)<span class="pg-gap" aria-hidden="true">…</span>@endif
                <a class="pg-n" href="{{ $paginator->url($paginator->lastPage()) }}">{{ $paginator->lastPage() }}</a>
            @endif

            @if ($paginator->hasMorePages())
                <a class="btn bo bs" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="btn bo bs is-disabled" aria-disabled="true">Next</span>
            @endif
        </div>
    </nav>
@endif
