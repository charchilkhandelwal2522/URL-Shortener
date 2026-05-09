@if ($paginator->hasPages())
    <nav class="app-pagination" role="navigation" aria-label="Pagination">
        <ul class="app-pagination__list">
            @if ($paginator->onFirstPage())
                <li class="app-pagination__item app-pagination__item--disabled"><span>Previous</span></li>
            @else
                <li class="app-pagination__item">
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
                </li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="app-pagination__item app-pagination__item--ellipsis"><span>{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="app-pagination__item app-pagination__item--active"><span>{{ $page }}</span></li>
                        @else
                            <li class="app-pagination__item"><a href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li class="app-pagination__item">
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
                </li>
            @else
                <li class="app-pagination__item app-pagination__item--disabled"><span>Next</span></li>
            @endif
        </ul>
    </nav>
@endif
