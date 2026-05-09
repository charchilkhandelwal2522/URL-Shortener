<nav class="dt-pager-buttons" aria-label="Pagination">
    @if ($paginator->onFirstPage())
        <span class="dt-pager__btn dt-pager__btn--disabled">Previous</span>
    @else
        <a class="dt-pager__btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
    @endif

    @if ($paginator->hasPages())
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="dt-pager__btn dt-pager__btn--ellipsis">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="dt-pager__btn dt-pager__btn--active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="dt-pager__btn" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
    @elseif ($paginator->total() > 0)
        <span class="dt-pager__btn dt-pager__btn--active" aria-current="page">1</span>
    @endif

    @if ($paginator->hasMorePages())
        <a class="dt-pager__btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
    @else
        <span class="dt-pager__btn dt-pager__btn--disabled">Next</span>
    @endif
</nav>
