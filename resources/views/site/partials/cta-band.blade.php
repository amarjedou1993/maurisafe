<section class="ms-cta-band" id="contact">
    <div class="ms-container ms-cta-band__inner" data-reveal>
        <div class="ms-stack">
            <h2 class="ms-display ms-h1">{{ __('Train your team before the next shift.') }}</h2>
            <p class="ms-lead">{{ __('Reserve public seats or ask for a session at your site. We answer within one working day.') }}</p>
        </div>
        <div class="ms-cluster ms-cta-band__actions">
            <a href="{{ localized_route('reserve') }}" class="ms-btn ms-btn--ink ms-btn--lg">{{ __('Reserve a seat') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></a>
            <a href="{{ config('maurisafe.contact.whatsapp') }}" class="ms-btn ms-btn--outline ms-btn--lg" rel="noopener" target="_blank"><x-icon name="whatsapp" />{{ __('WhatsApp us') }}</a>
        </div>
    </div>
</section>
