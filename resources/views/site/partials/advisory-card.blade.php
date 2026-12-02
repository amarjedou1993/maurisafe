{{-- Ink card that closes a course grid: corporate HSE advisory, links to a private session request. --}}
<div class="ms-card ms-card--ink ms-stack ms-advisory-card ms-advisory-card--cell" data-reveal>
    <span class="ms-eyebrow">{{ __('Corporate HSE advisory') }}</span>
    <h3 class="ms-h3">{{ __('Custom programs for your site') }}</h3>
    <ul class="ms-ticks">
        <li><x-icon name="check" />{{ __('Site-specific safety inductions and toolbox talk campaigns') }}</li>
        <li><x-icon name="check" />{{ __('Bespoke corporate training packages designed around client Safe Work Procedures (SWPs) and PPE matrices') }}</li>
    </ul>
    <a href="{{ localized_route('reserve', ['type' => 'private_session']) }}" class="ms-btn ms-btn--primary ms-mt-auto">{{ __('Request a private session') }}</a>
</div>
