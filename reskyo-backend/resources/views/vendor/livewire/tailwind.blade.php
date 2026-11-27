@php
if (! isset($scrollTo)) {
    $scrollTo = 'body';
}

$scrollIntoViewJsSnippet = ($scrollTo !== false)
    ? <<<JS
       (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
    JS
    : '';
@endphp

@if ($paginator->hasPages())
    @if ($paginator->onFirstPage())
        <span class="rk-page disabled" aria-disabled="true">&laquo; Prev</span>
    @else
        <button type="button" class="rk-page" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" dusk="previousPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.before" rel="prev">&laquo; Prev</button>
    @endif

    @foreach ($elements as $element)
        @if (is_string($element))
            <span class="rk-page disabled" aria-disabled="true">{{ $element }}</span>
        @endif

        @if (is_array($element))
            @foreach ($element as $page => $url)
                <span wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}">
                    @if ($page == $paginator->currentPage())
                        <span class="rk-page active" aria-current="page">{{ $page }}</span>
                    @else
                        <button type="button" class="rk-page" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" dusk="goToPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.after" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</button>
                    @endif
                </span>
            @endforeach
        @endif
    @endforeach

    @if ($paginator->hasMorePages())
        <button type="button" class="rk-page" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" dusk="nextPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.before" rel="next">Next &raquo;</button>
    @else
        <span class="rk-page disabled" aria-disabled="true">Next &raquo;</span>
    @endif
@endif
