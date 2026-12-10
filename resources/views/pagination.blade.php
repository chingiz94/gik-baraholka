@if($paginator->hasPages())
    <nav class="pagination" aria-label="Страницы списка">
        <span class="muted">@if($paginator->firstItem()){{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} из {{ $paginator->total() }}@endif</span>
        <div class="page-links">
            @if($paginator->onFirstPage())
                <span class="page-link disabled" aria-disabled="true">‹</span>
            @else
                <a class="page-link" href="{{ $paginator->previousPageUrl() }}" aria-label="Назад">‹</a>
            @endif
            @foreach($elements as $element)
                @if(is_string($element))
                    <span class="page-link disabled">{{ $element }}</span>
                @else
                    @foreach($element as $page => $url)
                        @if($page === $paginator->currentPage())
                            <span class="page-link current" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if($paginator->hasMorePages())
                <a class="page-link" href="{{ $paginator->nextPageUrl() }}" aria-label="Далее">›</a>
            @else
                <span class="page-link disabled" aria-disabled="true">›</span>
            @endif
        </div>
    </nav>
@endif
