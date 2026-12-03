{{-- Short answers to what people ask before reserving. Expects $course and $next (or null). --}}
@php
    $highfield = $course->accreditation === \App\Enums\Accreditation::Highfield;
    $faq = [
        [__('How much does it cost?'), $next?->feeLabel()
            ? __(':fee per participant for the next public date. Group prices for private sessions are quoted on request.', ['fee' => $next->feeLabel()])
            : __('The price depends on the date and the size of your group. We give you the price when we confirm your seat.')],
        [__('Do I pay when I reserve?'), __('No. Reserving is a request, not a payment. Our team calls or emails you within one working day to confirm.')],
        [__('Which language is it taught in?'), __('Sessions run in Arabic or English. Each date shows its language, and private sessions run in the language you choose.')],
        [__('Will I get a certificate?'), $highfield
            ? __('Yes. When you pass the assessment you receive an internationally recognised Highfield certificate.')
            : __('Yes. When you pass the assessment you receive a Maurisafe certificate.')],
        [__('Can you train my team on our site?'), __('Yes. We run this course at our centre in Nouakchott, on your site, or as a live online session for groups.')],
    ];
@endphp
<section class="ms-stack" id="faq" data-reveal>
    <h2 class="ms-title">{{ __('Questions people ask') }}</h2>
    <div class="ms-faq">
        @foreach ($faq as [$q, $a])
            <details class="ms-faq__item" @if ($loop->first) open @endif>
                <summary class="ms-faq__q">{{ $q }}<x-icon name="plus" class="ms-faq__icon" /></summary>
                <p class="ms-faq__a">{{ $a }}</p>
            </details>
        @endforeach
    </div>
</section>
