@if ($paginator->total() > 0)
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $start = max(1, $current - 2);
        $end = min($last, $current + 2);
        $sizes = [10, 25, 50, 100];
        $size = (int) $paginator->perPage();
        $query = collect(request()->query())->except(['page', 'per_page']);
    @endphp
    <div class="pager" aria-label="Pagination">
        <span class="pg-info">
            Showing <b>{{ $paginator->firstItem() }}</b>&ndash;<b>{{ $paginator->lastItem() }}</b> of <b>{{ $paginator->total() }}</b>
        </span>

        @if ($last > 1)
            <nav class="pg-links" aria-label="Pages">
                @if ($current > 1)
                    <a class="pg-n pg-edge" href="{{ $paginator->url(1) }}" rel="first" aria-label="First page">&laquo;</a>
                    <a class="pg-n" href="{{ $paginator->previousPageUrl() }}" rel="prev"><span class="pg-lbl">Prev</span></a>
                @else
                    <span class="pg-n pg-edge is-disabled" aria-disabled="true">&laquo;</span>
                    <span class="pg-n is-disabled" aria-disabled="true"><span class="pg-lbl">Prev</span></span>
                @endif

                @if ($start > 1)
                    <a class="pg-n" href="{{ $paginator->url(1) }}">1</a>
                    @if ($start > 2)<span class="pg-gap" aria-hidden="true">&hellip;</span>@endif
                @endif

                @foreach ($paginator->getUrlRange($start, $end) as $page => $url)
                    @if ($page === $current)
                        <span class="pg-n on" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="pg-n" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($end < $last)
                    @if ($end < $last - 1)<span class="pg-gap" aria-hidden="true">&hellip;</span>@endif
                    <a class="pg-n" href="{{ $paginator->url($last) }}">{{ $last }}</a>
                @endif

                @if ($paginator->hasMorePages())
                    <a class="pg-n" href="{{ $paginator->nextPageUrl() }}" rel="next"><span class="pg-lbl">Next</span></a>
                    <a class="pg-n pg-edge" href="{{ $paginator->url($last) }}" rel="last" aria-label="Last page">&raquo;</a>
                @else
                    <span class="pg-n is-disabled" aria-disabled="true"><span class="pg-lbl">Next</span></span>
                    <span class="pg-n pg-edge is-disabled" aria-disabled="true">&raquo;</span>
                @endif
            </nav>
        @endif

        <form class="pg-size" method="get">
            @foreach ($query as $key => $value)
                @if (! is_array($value) && $value !== '' && $value !== null)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach
            <label class="pg-size-lbl">
                Rows per page
                <select name="per_page" data-act="perpage" aria-label="Rows per page">
                    @foreach ($sizes as $option)
                        <option value="{{ $option }}" @selected($size === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
        </form>
    </div>
@endif
