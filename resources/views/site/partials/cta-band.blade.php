<section class="ms-section ms-cta-band" id="contact">
    <div class="ms-container ms-stack ms-stack--lg ms-cta-band__inner" data-reveal>
        <span class="ms-rule" aria-hidden="true"></span>
        <h2 class="ms-display ms-h2">{{ __('Partner With Maurisafe Training') }}</h2>
        <p class="ms-lead">{{ __('Build a safer, compliant, and resilient workforce today.') }}</p>
        <div class="ms-cluster ms-cta-band__actions">
            <a href="{{ localized_route('reserve') }}" class="ms-btn ms-btn--primary ms-btn--lg">{{ __('Reserve a seat') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></a>
            <a href="{{ config('maurisafe.contact.whatsapp') }}" class="ms-btn ms-btn--outline-light ms-btn--lg" rel="noopener" target="_blank"><x-icon name="whatsapp" />{{ __('WhatsApp') }} <span class="ms-ltr">{{ config('maurisafe.contact.phone') }}</span></a>
        </div>
    </div>
</section>
