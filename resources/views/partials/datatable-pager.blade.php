{{-- Required: $paginator (LengthAwarePaginator), $pageParam (string, e.g. clients_page) --}}
@php
    $allowed = [10, 25, 50, 100];
    $currentPerPage = (int) request('per_page', 10);
    if (! in_array($currentPerPage, $allowed, true)) {
        $currentPerPage = 10;
    }
    $first = $paginator->firstItem();
    $last = $paginator->lastItem();
    $total = $paginator->total();
@endphp

<div class="dt-pager">
    <div class="dt-pager__left">
        <form method="GET" action="{{ url()->current() }}" class="dt-pager__per-form">
            @foreach (request()->query() as $key => $value)
                @if ($key === $pageParam || $key === 'per_page')
                    @continue
                @endif
                @if (is_array($value))
                    @continue
                @endif
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <input type="hidden" name="{{ $pageParam }}" value="1">
            <span class="dt-pager__label">Show</span>
            <select name="per_page" class="dt-pager__select" onchange="this.form.submit()" aria-label="Rows per page">
                @foreach ($allowed as $n)
                    <option value="{{ $n }}" @selected($currentPerPage === $n)>{{ $n }}</option>
                @endforeach
            </select>
            <span class="dt-pager__label">entries</span>
        </form>
    </div>
    <div class="dt-pager__right">
        <span class="dt-pager__info">
            Showing {{ $first ?? 0 }} to {{ $last ?? 0 }} of {{ $total }} entries
        </span>
        <div class="dt-pager__nav">
            {{ $paginator->withQueryString()->links('pagination.datatable-buttons') }}
        </div>
    </div>
</div>
