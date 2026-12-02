<div class="ms-card ms-stack ms-aside-card">
    <h2 class="ms-card__title">{{ __('What happens next') }}</h2>
    <ol class="ms-next-steps">
        <li>{{ __('We confirm the seat and session details.') }}</li>
        <li>{{ __('You receive joining instructions.') }}</li>
        <li>{{ __('Attend, pass the assessment, get certified.') }}</li>
    </ol>
</div>
<div class="ms-card ms-card--ink ms-stack ms-aside-card">
    <h2 class="ms-card__title">{{ __('Questions first?') }}</h2>
    <p class="ms-muted ms-small">{{ __('Our team answers by phone or WhatsApp.') }}</p>
    <a href="{{ config('maurisafe.contact.whatsapp') }}" class="ms-btn ms-btn--primary" rel="noopener" target="_blank"><x-icon name="whatsapp" /><span class="ms-ltr">{{ config('maurisafe.contact.phone') }}</span></a>
    <a href="mailto:{{ config('maurisafe.contact.email') }}" class="ms-small ms-on-ink-link">{{ config('maurisafe.contact.email') }}</a>
</div>
