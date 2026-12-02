{{-- Short confirmations after an action ("Saved", "Disabled"). They slide in at the
     bottom corner and leave on their own after a few seconds (kept while hovered or
     focused). Without JavaScript they simply stay on screen. --}}
@php
    $toasts = array_filter([
        'success' => session('status'),
        'danger' => session('error'),
    ]);
@endphp
<div class="ms-toasts" aria-live="polite" data-toasts>
    @foreach ($toasts as $tone => $text)
        <div class="ms-toast ms-toast--{{ $tone }}" role="{{ $tone === 'danger' ? 'alert' : 'status' }}" data-toast>
            <span class="ms-toast__icon"><x-icon :name="$tone === 'danger' ? 'alert' : 'check-circle'" /></span>
            <p class="ms-toast__text">{{ $text }}</p>
            <button type="button" class="ms-toast__close" data-toast-close aria-label="{{ __('Dismiss') }}"><x-icon name="close" /></button>
            <span class="ms-toast__timer" aria-hidden="true"></span>
        </div>
    @endforeach
</div>
