@if ($paginator->hasPages())
    <div class="pagination" role="navigation">
        @if ($paginator->onFirstPage())
            <span class="page-btn disabled">&laquo;</span>
        @else
            <a class="page-btn" href="{{ $paginator->previousPageUrl() }}">&laquo;</a>
        @endif

        <span class="page-num active">{{ $paginator->currentPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="page-btn" href="{{ $paginator->nextPageUrl() }}">&raquo;</a>
        @else
            <span class="page-btn disabled">&raquo;</span>
        @endif
    </div>
@endif
