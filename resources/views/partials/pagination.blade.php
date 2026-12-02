@if ($paginator->hasPages())
    <nav class="pagination" aria-label="التنقل بين الصفحات">
        @if ($paginator->onFirstPage())
            <span class="page-link is-disabled">السابق</span>
        @else
            <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">السابق</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="page-link is-disabled">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="page-link is-active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">التالي</a>
        @else
            <span class="page-link is-disabled">التالي</span>
        @endif
    </nav>
@endif
