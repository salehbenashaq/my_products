@if ($paginator->hasPages())
    <nav class="pagination" aria-label="{{ __('ui.pagination') }}">
        @if ($paginator->onFirstPage())
            <span class="page-link is-disabled">{{ __('ui.previous') }}</span>
        @else
            <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('ui.previous') }}</a>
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
            <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('ui.next') }}</a>
        @else
            <span class="page-link is-disabled">{{ __('ui.next') }}</span>
        @endif
    </nav>
@endif
