{{-- Review versions, newest first. Needs $versions; $showReviewer adds who wrote each. --}}
@if ($versions->isEmpty())
    <div class="ms-empty ms-empty--compact">
        <span class="ms-empty__icon"><x-icon name="message" /></span>
        <h3>{{ __('No reviews yet') }}</h3>
    </div>
@else
    <ol class="ms-rv-versions">
        @foreach ($versions as $v)
            <li class="ms-rv-versions__item @unless ($v->is_current) is-old @endunless">
                <div class="ms-rv-versions__head">
                    @include('review.partials.verdict', ['verdict' => $v->verdict])
                    @if ($showReviewer)<strong class="ms-small">{{ $v->reviewer?->name }}</strong>@endif
                    <span class="ms-small ms-faint">{{ __('v:n', ['n' => $v->version]) }}@unless ($v->is_current) · {{ __('replaced') }}@endunless</span>
                    <time class="ms-small ms-faint" datetime="{{ $v->created_at->toIso8601String() }}" title="{{ $v->created_at->format('Y-m-d H:i') }}">{{ $v->created_at->locale(app()->getLocale())->translatedFormat('j M Y, H:i') }}</time>
                </div>
                @if ($v->body)
                    <p class="ms-rv-versions__body" dir="auto">{{ $v->body }}</p>
                @else
                    <p class="ms-rv-versions__body ms-faint">{{ __('No comment.') }}</p>
                @endif
            </li>
        @endforeach
    </ol>
@endif
