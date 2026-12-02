{{-- Newer / older pager for a paginator $page. --}}
@if ($page->hasPages())
    <nav class="ms-pager" aria-label="{{ __('Pages') }}">
        <span class="ms-small ms-faint">{{ __('Page :page of :last', ['page' => $page->currentPage(), 'last' => $page->lastPage()]) }}</span>
        <div class="ms-cluster">
            @if ($page->previousPageUrl())<a class="ms-btn ms-btn--outline ms-btn--sm" href="{{ $page->previousPageUrl() }}" rel="prev"><x-icon name="arrow-left" class="ms-flip-rtl" />{{ __('Newer') }}</a>@endif
            @if ($page->nextPageUrl())<a class="ms-btn ms-btn--outline ms-btn--sm" href="{{ $page->nextPageUrl() }}" rel="next">{{ __('Older') }}<x-icon name="arrow-right" class="ms-flip-rtl" /></a>@endif
        </div>
    </nav>
@endif
