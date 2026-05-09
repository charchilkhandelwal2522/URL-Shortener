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
