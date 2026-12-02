@extends('layouts.site', ['active' => null])

@section('title', __('International Health & Safety Training in Mauritania'))
@section('description', __('Highfield approved HSE training centre in Nouakchott: first aid, fire safety, work at height, confined space and risk assessment courses, plus HSE consultancy.'))

@section('content')
{{-- Hero --}}
<section class="ms-hero ms-hero--photo ms-hero--home">
    <x-photo name="hero-home" class="ms-hero__media" :eager="true" icon="hard-hat" />
    <div class="ms-hero__scrim" aria-hidden="true"></div>
    <div class="ms-container ms-section ms-hero__grid">
      <div class="ms-stack ms-stack--lg ms-hero__copy">
        <span class="ms-eyebrow ms-rise ms-delay-1">{{ __('Maurisafe Training · Nouakchott, Mauritania') }}</span>
        <h1 class="ms-display ms-h1 ms-hero__title ms-rise ms-delay-2">{!! __('International Health & <span class="ms-accent-text">Safety</span> Training in Mauritania.') !!}</h1>
        <p class="ms-lead ms-rise ms-delay-3">{{ __('Equip your workforce with globally recognized certifications. Practical, compliance-driven Occupational Health, Safety, and Environment (HSE) training delivered in Nouakchott or on-site at your operational facility.') }}</p>
        <div class="ms-cluster ms-rise ms-delay-4">
            <a href="#upcoming" class="ms-btn ms-btn--primary ms-btn--lg">{{ __('View upcoming courses') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></a>
            <a href="{{ localized_route('reserve', ['type' => 'private_session']) }}" class="ms-btn ms-btn--outline-light ms-btn--lg">{{ __('Request a private session') }}</a>
        </div>
      </div>
      @if ($sessions->isNotEmpty())
        {{-- Next sessions at a glance (desktop) --}}
        <aside class="ms-hero__aside ms-rise ms-delay-4" aria-label="{{ __('Next public courses') }}">
            <div class="ms-next">
                <div class="ms-next__head">
                    <span class="ms-next__live" aria-hidden="true"></span>
                    <span>{{ __('Next public courses') }}</span>
                </div>
                <ul class="ms-next__list">
                    @foreach ($sessions->take(3) as $session)
                        <li>
                            <a href="{{ localized_route('reserve', ['session' => $session->id]) }}" class="ms-next__item">
                                @include('site.partials.date-chip', ['date' => $session->starts_on])
                                <span class="ms-next__text">
                                    <strong>{{ $session->course->title() }}</strong>
                                    <span>{{ $session->language->label() }} · {{ $session->course->durationLabel() }}</span>
                                </span>
                                <x-icon name="arrow-right" class="ms-next__arrow ms-flip-rtl" />
                            </a>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ localized_route('courses.index') }}#calendar" class="ms-next__all">{{ __('Full calendar') }} <x-icon name="arrow-right" class="ms-flip-rtl" /></a>
            </div>
        </aside>
      @endif
    </div>
</section>

{{-- Accreditations, overlapping the hero --}}
<div class="ms-overlap">
    <div class="ms-container">
        <div class="ms-overlap__panel ms-rise ms-delay-5">
            <div class="ms-stack ms-stack--xs">
                <x-highfield-badge class="ms-highfield--panel" />
                <span class="ms-small ms-muted">{{ __('Globally recognized qualifications') }}</span>
            </div>
            <div class="ms-stack ms-stack--xs">
                <span class="ms-overlap__icon" aria-hidden="true"><x-icon name="award" /></span>
                <strong class="ms-h3">{{ __('IOSH & NEBOSH') }}</strong>
                <strong>{{ __('Level 6 Diploma Leadership') }}</strong>
                <span class="ms-small ms-muted">{{ __('18+ years frontline industrial experience') }}</span>
            </div>
            <div class="ms-stack ms-stack--xs">
                <span class="ms-overlap__icon" aria-hidden="true"><x-icon name="languages" /></span>
                <strong class="ms-h3">{{ __('2 Languages') }}</strong>
                <strong>{{ __('Arabic · English') }}</strong>
                <span class="ms-small ms-muted">{{ __('Bilingual delivery for local and international teams') }}</span>
            </div>
        </div>
    </div>
</div>

{{-- Upcoming public courses --}}
<section class="ms-section" id="upcoming">
    <div class="ms-container ms-stack ms-stack--lg">
        <div class="ms-section-head" data-reveal>
            <div class="ms-stack">
                <span class="ms-eyebrow">{{ __('Public courses') }}</span>
                <h2 class="ms-display ms-h2">{{ __('Upcoming Public Courses in Nouakchott') }}</h2>
                <p class="ms-lead">{{ __('Reserve seats for individual professionals or small teams. Need custom dates? Request a private session.') }}</p>
            </div>
            <a href="{{ localized_route('courses.index') }}#calendar" class="ms-btn ms-btn--outline">{{ __('Full calendar') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></a>
        </div>
        <div data-reveal>
            @if ($sessions->isNotEmpty())
                @include('site.partials.sessions-table')
            @else
                @include('site.partials.no-sessions')
            @endif
        </div>
    </div>
</section>

{{-- At a glance --}}
<section class="ms-section ms-section--ink">
    <div class="ms-container ms-stack ms-stack--lg">
        <div class="ms-stack ms-center-head" data-reveal>
            <span class="ms-eyebrow">{{ __('Maurisafe at a glance') }}</span>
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
                <span class="ms-eyebrow">{{ __('Training programs') }}</span>
                <h2 class="ms-display ms-h2">{{ __('International accredited qualifications') }}</h2>
                <p class="ms-lead">{{ __('Structured, competency-based programs for frontline workers, supervisors, and management.') }}</p>
            </div>
            <a href="{{ localized_route('courses.index') }}" class="ms-btn ms-btn--outline">{{ __('All courses') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></a>
        </div>
        <div class="ms-grid ms-grid--cards">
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
                <span class="ms-eyebrow">{{ __('Technical HSE consultancy') }}</span>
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
            <x-photo name="consultancy" class="ms-split__photo" icon="clipboard" />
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
            <span class="ms-eyebrow">{{ __('Sectors we serve') }}</span>
            <h2 class="ms-display ms-h2">{{ __('Built for high-risk industries') }}</h2>
        </div>
        <div class="ms-grid ms-grid--sectors">
            @foreach ([
                ['sector-mining', __('Mining & Quarrying'), 'hard-hat'],
                ['sector-energy', __('Oil, Gas & Energy'), 'flame'],
                ['sector-construction', __('Construction & Infrastructure'), 'building'],
                ['sector-logistics', __('Manufacturing, Logistics & Port Operations'), 'activity'],
            ] as [$photo, $label, $icon])
                <div class="ms-tile" data-reveal>
                    <div class="ms-zoom"><x-photo :name="$photo" class="ms-zoom__inner" :icon="$icon" /></div>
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
            <span class="ms-eyebrow">{{ __('Who we are') }}</span>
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
