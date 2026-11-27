@if ($paginator->hasPages())
    @if ($paginator->onFirstPage())
        <span class="rk-page disabled" aria-disabled="true">&laquo; Prev</span>
    @else
        <a class="rk-page" href="{{ $paginator->previousPageUrl() }}" rel="prev">&laquo; Prev</a>
    @endif

    @foreach ($elements as $element)
        @if (is_string($element))
            <span class="rk-page disabled" aria-disabled="true">{{ $element }}</span>
        @endif

        @if (is_array($element))
            @foreach ($element as $page => $url)
                @if ($page == $paginator->currentPage())
                    <span class="rk-page active" aria-current="page">{{ $page }}</span>
                @else
                    <a class="rk-page" href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach
        @endif
    @endforeach

    @if ($paginator->hasMorePages())
        <a class="rk-page" href="{{ $paginator->nextPageUrl() }}" rel="next">Next &raquo;</a>
    @else
        <span class="rk-page disabled" aria-disabled="true">Next &raquo;</span>
    @endif
@endif
