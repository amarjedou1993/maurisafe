{{-- Phones only: Reserve, Call and WhatsApp stay within thumb reach on every public page.
     A page can replace the main button with @section('actionbar') (the course page does). --}}
@php($contact = config('maurisafe.contact'))
<div class="ms-actionbar" data-actionbar>
    @hasSection('actionbar')
        @yield('actionbar')
    @else
        <a href="{{ localized_route('reserve') }}" class="ms-actionbar__main">{{ __('Reserve a seat') }} <x-icon name="arrow-right" class="ms-flip-rtl" /></a>
    @endif
    <a href="tel:{{ $contact['phone_link'] }}" class="ms-actionbar__icon" aria-label="{{ __('Call us') }}"><x-icon name="phone" /></a>
    <a href="{{ $contact['whatsapp'] }}" class="ms-actionbar__icon ms-actionbar__icon--wa" rel="noopener" target="_blank" aria-label="{{ __('WhatsApp') }}"><x-icon name="whatsapp" /></a>
</div>
