{{--
    Foot of a list: "Showing 1 to 25 of 140", rows per page and page numbers.
    Needs $page (a LengthAwarePaginator). Optional $noun: a trans_choice string for the count.
--}}
@php
    $total = $page->total();
    $current = $page->currentPage();
    $last = $page->lastPage();
    // First, last, and two either side of the current page; gaps become "…".
    $numbers = collect([1, $last])->merge(range(max(1, $current - 1), min($last, $current + 1)))
        ->unique()->sort()->values();
    // A gap of a single page shows that page instead of "…".
    $numbers = $numbers->flatMap(fn ($n, $i) => $i > 0 && $n - $numbers[$i - 1] === 2 ? [$n - 1, $n] : [$n])->values();
    $keep = collect(request()->query())->except(['page', 'per_page'])->filter(fn ($v) => ! is_array($v) && $v !== '' && $v !== null);
@endphp
@if ($total > 0)
    <nav class="ms-pager" aria-label="{{ __('Pages') }}">
        <p class="ms-pager__summary">
            {!! __('Showing :from to :to of :total', [
                'from' => '<b>'.number_format($page->firstItem()).'</b>',
                'to' => '<b>'.number_format($page->lastItem()).'</b>',
                'total' => '<b>'.number_format($total).'</b>',
            ]) !!}
        </p>

        <form method="GET" class="ms-pager__size" data-auto-submit>
            @foreach ($keep as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
            <label for="per-page-{{ $page->getPageName() }}">{{ __('Rows per page') }}</label>
            <select class="ms-select ms-select--sm" id="per-page-{{ $page->getPageName() }}" name="per_page">
                @foreach (\App\Support\ListView::PER_PAGE as $size)
                    <option value="{{ $size }}" @selected($page->perPage() === $size)>{{ $size }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Apply') }}</button></noscript>
        </form>

        @if ($last > 1)
            <ul class="ms-pager__pages">
                <li>
                    @if ($page->onFirstPage())
                        <span class="ms-pager__btn is-disabled" aria-hidden="true"><x-icon name="chevron-left" class="ms-flip-rtl" /></span>
                    @else
                        <a class="ms-pager__btn" href="{{ $page->previousPageUrl() }}" rel="prev" aria-label="{{ __('Previous page') }}"><x-icon name="chevron-left" class="ms-flip-rtl" /></a>
                    @endif
                </li>
                @foreach ($numbers as $i => $n)
                    @if ($i > 0 && $n - $numbers[$i - 1] > 1)
                        <li><span class="ms-pager__gap" aria-hidden="true">…</span></li>
                    @endif
                    <li>
                        @if ($n === $current)
                            <span class="ms-pager__btn is-current" aria-current="page">{{ $n }}</span>
                        @else
                            <a class="ms-pager__btn" href="{{ $page->url($n) }}" aria-label="{{ __('Page :n', ['n' => $n]) }}">{{ $n }}</a>
                        @endif
                    </li>
                @endforeach
                <li>
                    @if ($page->hasMorePages())
                        <a class="ms-pager__btn" href="{{ $page->nextPageUrl() }}" rel="next" aria-label="{{ __('Next page') }}"><x-icon name="chevron-right" class="ms-flip-rtl" /></a>
                    @else
                        <span class="ms-pager__btn is-disabled" aria-hidden="true"><x-icon name="chevron-right" class="ms-flip-rtl" /></span>
                    @endif
                </li>
            </ul>
        @endif
    </nav>
@endif
