<div class="ms-card ms-sent" role="status" tabindex="-1" data-autofocus>
    <svg class="ms-done-check" viewBox="0 0 96 96" aria-hidden="true"><circle cx="48" cy="48" r="44"/><path d="M28 50 L42 63 L70 33"/></svg>
    <h2 class="ms-title">{{ $title }}</h2>
    <p class="ms-muted">{{ $text }}</p>
    <div class="ms-cluster">
        <a href="{{ localized_route('courses.index') }}" class="ms-btn ms-btn--outline">{{ __('Browse courses') }}</a>
        <a href="{{ localized_route('home') }}" class="ms-btn ms-btn--ghost">{{ __('Back to home') }}</a>
    </div>
</div>
