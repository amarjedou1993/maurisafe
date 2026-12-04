{{-- Short confirmations after an action ("Saved", "Disabled"). They slide in at the
     bottom corner and leave on their own after a few seconds (kept while hovered or
     focused). Without JavaScript they simply stay on screen. --}}
@php
    $toasts = array_filter([
        'success' => session('status'),
        'danger' => session('error'),
    ]);
@endphp
<div class="ms-toasts" aria-live="polite" data-toasts data-dismiss="{{ __('Dismiss') }}">
    @foreach ($toasts as $tone => $text)
        <div class="ms-toast ms-toast--{{ $tone }}" role="{{ $tone === 'danger' ? 'alert' : 'status' }}" data-toast>
            <span class="ms-toast__icon"><x-icon :name="$tone === 'danger' ? 'alert' : 'check-circle'" /></span>
            <p class="ms-toast__text">{{ $text }}</p>
            @if ($tone === 'success' && session('undo'))
                <form method="POST" action="{{ session('undo')['url'] }}" class="ms-toast__action">
                    @csrf @method('PUT')
                    <input type="hidden" name="token" value="{{ session('undo')['token'] }}">
                    <button type="submit" class="ms-toast__undo">{{ __('Undo') }}</button>
                </form>
            @endif
            <button type="button" class="ms-toast__close" data-toast-close aria-label="{{ __('Dismiss') }}"><x-icon name="close" /></button>
            <span class="ms-toast__timer" aria-hidden="true"></span>
        </div>
    @endforeach
</div>
