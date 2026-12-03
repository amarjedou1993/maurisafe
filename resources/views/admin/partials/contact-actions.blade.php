{{-- Call, WhatsApp and email buttons for a person. Needs $phone, $digits, $email, $name. --}}
<div class="ms-contact-actions">
    @if ($digits)
        <a href="tel:+{{ ltrim($digits, '+') }}" class="ms-btn ms-btn--outline ms-btn--sm"><x-icon name="phone" />{{ __('Call') }}</a>
        <a href="https://wa.me/{{ $digits }}" class="ms-btn ms-btn--outline ms-btn--sm" target="_blank" rel="noopener"><x-icon name="whatsapp" />{{ __('WhatsApp') }}</a>
    @endif
    @if ($email)
        <a href="mailto:{{ $email }}" class="ms-btn ms-btn--outline ms-btn--sm"><x-icon name="mail" />{{ __('Email') }}</a>
    @endif
</div>
