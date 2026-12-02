<div class="ms-card ms-sent" role="status" tabindex="-1" data-autofocus>
    <span class="ms-sent__icon"><x-icon name="check-circle" /></span>
    <h2 class="ms-title">{{ $title }}</h2>
    <p class="ms-muted">{{ $text }}</p>
    <div class="ms-cluster">
        <a href="{{ localized_route('courses.index') }}" class="ms-btn ms-btn--outline">{{ __('Browse courses') }}</a>
        <a href="{{ localized_route('home') }}" class="ms-btn ms-btn--ghost">{{ __('Back to home') }}</a>
    </div>
</div>
