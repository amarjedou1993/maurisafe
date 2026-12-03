@extends('layouts.site', ['active' => null])

@section('title', __('International Health & Safety Training in Mauritania'))
@section('description', __('Highfield approved HSE training centre in Nouakchott: first aid, fire safety, work at height, confined space and risk assessment courses, plus HSE consultancy.'))

@section('content')
{{-- Hero: headline with the Safety Line, photo in the logo's shield outline, next session ticket --}}
<section class="ms-hero2">
    <div class="ms-container ms-hero2__grid">
        <div class="ms-hero2__copy">
            <span class="ms-overline ms-rise ms-delay-1">{{ __('Highfield Approved Centre · Nouakchott') }}</span>
            <h1 class="ms-display ms-hero2__title ms-rise ms-delay-2">{!! __('International Health & <span class="ms-sline">Safety</span> Training in Mauritania.') !!}</h1>
            <p class="ms-lead ms-rise ms-delay-3">{{ __('Equip your workforce with globally recognized certifications. Practical, compliance-driven Occupational Health, Safety, and Environment (HSE) training delivered in Nouakchott or on-site at your operational facility.') }}</p>
            <div class="ms-cluster ms-rise ms-delay-4">
                <a href="#upcoming" class="ms-btn ms-btn--primary ms-btn--lg">{{ __('See upcoming courses') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></a>
                <a href="{{ localized_route('reserve', ['type' => 'private_session']) }}" class="ms-btn ms-btn--outline ms-btn--lg">{{ __('Request a private session') }}</a>
            </div>
            <div class="ms-trust ms-rise ms-delay-5">
                <x-highfield-badge class="ms-trust__badge" />
                <span class="ms-trust__item"><strong>{{ __('18+ years') }}</strong>{{ __('frontline industrial experience') }}</span>
                <span class="ms-trust__item"><strong>{{ __('Arabic & English') }}</strong>{{ __('delivery') }}</span>
            </div>
        </div>
        <div class="ms-hero2__visual ms-rise ms-delay-3">
            <div class="ms-shieldwin ms-duo">
                <x-photo name="hero-home" class="ms-shieldwin__photo" :eager="true" icon="hard-hat" sizes="(max-width: 900px) 70vw, 470px" />
            </div>
            @if ($sessions->isNotEmpty())
                @include('site.partials.session-ticket', ['session' => $sessions->first(), 'float' => true, 'label' => __('Next public course')])
            @endif
        </div>
    </div>
</section>

{{-- Upcoming public courses as tickets --}}
<section class="ms-section ms-section--alt ms-rail" id="upcoming">
    <div class="ms-container ms-stack ms-stack--lg">
        <div class="ms-section-head" data-reveal>
            <div class="ms-stack">
                <span class="ms-overline">{{ __('Public courses') }}</span>
                <h2 class="ms-display ms-h2">{{ __('Upcoming in Nouakchott') }}</h2>
                <p class="ms-lead">{{ __('Reserve seats for individual professionals or small teams. Need custom dates? Request a private session.') }}</p>
            </div>
            <a href="{{ localized_route('courses.index') }}#calendar" class="ms-btn ms-btn--outline">{{ __('Full calendar') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></a>
        </div>
        @if ($sessions->isNotEmpty())
            <div class="ms-tickets ms-tickets--home ms-swipe" data-swipe data-reveal>
                @foreach ($sessions as $session)
                    @include('site.partials.session-ticket')
                @endforeach
            </div>
        @else
            @include('site.partials.no-sessions')
        @endif
    </div>
</section>

{{-- At a glance --}}
<section class="ms-section ms-section--ink">
    <div class="ms-container ms-stack ms-stack--lg">
        <div class="ms-stack ms-center-head" data-reveal>
            <span class="ms-overline">{{ __('Maurisafe at a glance') }}</span>
            <h2 class="ms-display ms-h2">{{ __('Raising workplace safety standards across Mauritania') }}</h2>
        </div>
        <div class="ms-stats-band" data-reveal>
            <div><span class="ms-stats-band__value"><span data-count="18">18</span><span class="ms-accent-text">+</span></span><span class="ms-stats-band__label">{{ __('years frontline industrial experience') }}</span></div>
            <div><span class="ms-stats-band__value"><span data-count="{{ $highfieldCount }}">{{ $highfieldCount }}</span></span><span class="ms-stats-band__label">{{ __('Highfield accredited qualifications') }}</span></div>
            <div><span class="ms-stats-band__value"><span data-count="2">2</span></span><span class="ms-stats-band__label">{{ __('training languages') }}</span></div>
            <div><span class="ms-stats-band__value"><span data-count="4">4</span></span><span class="ms-stats-band__label">{{ __('high-risk sectors served') }}</span></div>
        </div>
    </div>
</section>

{{-- Training programs --}}
<section class="ms-section ms-section--alt" id="training">
    <div class="ms-container ms-stack ms-stack--lg">
        <div class="ms-section-head" data-reveal>
            <div class="ms-stack">
                <span class="ms-overline">{{ __('Training programs') }}</span>
                <h2 class="ms-display ms-h2">{{ __('International accredited qualifications') }}</h2>
                <p class="ms-lead">{{ __('Structured, competency-based programs for frontline workers, supervisors, and management.') }}</p>
            </div>
            <a href="{{ localized_route('courses.index') }}" class="ms-btn ms-btn--outline">{{ __('All courses') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></a>
        </div>
        <div class="ms-grid ms-grid--cards ms-swipe" data-swipe>
            @foreach ($courses as $course)
                @include('site.partials.course-card')
            @endforeach
            @include('site.partials.advisory-card')
        </div>
    </div>
</section>

{{-- Consultancy --}}
<section class="ms-section" id="consultancy">
    <div class="ms-container ms-split">
        <div class="ms-stack ms-stack--lg">
            <div class="ms-stack" data-reveal>
                <span class="ms-overline">{{ __('Technical HSE consultancy') }}</span>
                <h2 class="ms-display ms-h2">{{ __('From tender to site audit') }}</h2>
            </div>
            <ol class="ms-services">
                @foreach ([
                    [__('HSE Plans Preparation'), __('Site-specific HSE management plans for tenders and projects.')],
                    [__('Risk Assessments'), __('Structured HIRA, Job Safety Analyses, and control matrices.')],
                    [__('Site Inspections'), __('Independent workplace audits and corrective action tracking.')],
                ] as $i => [$title, $text])
                    <li class="ms-services__item" data-reveal>
                        <span class="ms-services__num" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                        <div class="ms-stack ms-stack--xs">
                            <h3 class="ms-h4">{{ $title }}</h3>
                            <p class="ms-muted">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
            <a href="{{ localized_route('contact', ['subject' => 'consultancy']) }}" class="ms-btn ms-btn--ink" data-reveal>{{ __('Talk to a consultant') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></a>
        </div>
        <div class="ms-split__media" data-reveal>
            <x-photo name="consultancy" class="ms-split__photo" icon="clipboard" sizes="(max-width: 900px) 100vw, 45vw" />
            <span class="ms-split__accent" aria-hidden="true"></span>
            <div class="ms-float-card" aria-hidden="true">
                <span class="ms-float-card__icon"><x-icon name="check-circle" /></span>
                <span><strong>{{ __('HSE Plans Preparation') }}</strong><span>{{ __('Risk Assessments') }} · {{ __('Site Inspections') }}</span></span>
            </div>
        </div>
    </div>
</section>

{{-- Sectors --}}
<section class="ms-section ms-section--alt" id="sectors">
    <div class="ms-container ms-stack ms-stack--lg">
        <div class="ms-stack" data-reveal>
            <span class="ms-overline">{{ __('Sectors we serve') }}</span>
            <h2 class="ms-display ms-h2">{{ __('Built for high-risk industries') }}</h2>
        </div>
        <div class="ms-grid ms-grid--sectors ms-swipe" data-swipe>
            @foreach ([
                ['sector-mining', __('Mining & Quarrying'), 'hard-hat'],
                ['sector-energy', __('Oil, Gas & Energy'), 'flame'],
                ['sector-construction', __('Construction & Infrastructure'), 'building'],
                ['sector-logistics', __('Manufacturing, Logistics & Port Operations'), 'activity'],
            ] as [$photo, $label, $icon])
                <div class="ms-tile" data-reveal>
                    <div class="ms-zoom"><x-photo :name="$photo" class="ms-zoom__inner" :icon="$icon" sizes="(max-width: 640px) 80vw, 25vw" /></div>
                    <h3 class="ms-tile__label">{{ $label }}</h3>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- About (client copy), mission, vision, key highlights --}}
<section class="ms-section" id="about">
    <div class="ms-container ms-split ms-split--top">
        <div class="ms-stack ms-stack--lg" data-reveal>
            <span class="ms-overline">{{ __('Who we are') }}</span>
            <h2 class="ms-display ms-h2">{{ __('About Maurisafe Training') }}</h2>
            @include('site.partials.about-copy')
            <a href="{{ localized_route('about') }}" class="ms-btn ms-btn--outline">{{ __('More about us') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></a>
        </div>
        <div class="ms-stack">
            @include('site.partials.mission-vision')
        </div>
    </div>
    <div class="ms-container">
        @include('site.partials.key-highlights')
    </div>
</section>

@include('site.partials.cta-band')
@endsection
