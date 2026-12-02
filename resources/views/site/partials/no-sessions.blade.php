<div class="ms-card ms-card--flush">
    <div class="ms-empty">
        <span class="ms-empty__icon"><x-icon name="calendar" /></span>
        <h3>{{ __('New public dates are being scheduled') }}</h3>
        <p>{{ __('Tell us which course you need and we will call you with the next date, or book a private session for your team.') }}</p>
        <div class="ms-cluster">
            <a href="{{ localized_route('reserve', ['type' => 'private_session']) }}" class="ms-btn ms-btn--primary ms-btn--sm">{{ __('Request a private session') }}</a>
            <a href="{{ localized_route('contact') }}" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Contact us') }}</a>
        </div>
    </div>
</div>
