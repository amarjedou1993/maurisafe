@extends('layouts.site', ['active' => null])

@section('title', __('Certified HSE training in Mauritania'))
@section('description', __('Highfield approved HSE training centre in Nouakchott: first aid, fire safety, work at height, confined space and risk assessment courses, plus HSE consultancy.'))

@section('content')
{{-- Hero --}}
<section class="ms-hero ms-hero--photo ms-hero--home">
    <x-photo name="hero-home" class="ms-hero__media" :eager="true" icon="hard-hat" />
    <div class="ms-hero__scrim" aria-hidden="true"></div>
    <div class="ms-container ms-section ms-stack ms-stack--lg">
        <span class="ms-eyebrow ms-rise ms-delay-1">{{ __('Maurisafe Training · Nouakchott, Mauritania') }}</span>
        <h1 class="ms-display ms-h1 ms-hero__title ms-rise ms-delay-2">{!! __('Occupational Health & <span class="ms-accent-text">Safety</span> Excellence') !!}</h1>
        <p class="ms-lead ms-rise ms-delay-3">{{ __('Certified HSE training and consultancy for high-risk industries across Mauritania.') }}</p>
        <div class="ms-cluster ms-rise ms-delay-4">
            <a href="#upcoming" class="ms-btn ms-btn--primary ms-btn--lg">{{ __('View upcoming courses') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></a>
            <a href="{{ localized_route('reserve', ['type' => 'private_session']) }}" class="ms-btn ms-btn--outline-light ms-btn--lg">{{ __('Request a private session') }}</a>
        </div>
    </div>
</section>

{{-- Accreditations, overlapping the hero --}}
<div class="ms-overlap">
    <div class="ms-container">
        <div class="ms-overlap__panel ms-rise ms-delay-5">
            <div class="ms-stack ms-stack--xs">
                <strong class="ms-h3 ms-accent-text">{{ __('Highfield') }}</strong>
                <strong>{{ __('Approved Training Center') }}</strong>
                <span class="ms-small ms-muted">{{ __('Globally recognized qualifications') }}</span>
            </div>
            <div class="ms-stack ms-stack--xs">
                <strong class="ms-h3">{{ __('IOSH & NEBOSH') }}</strong>
                <strong>{{ __('Level 6 Diploma Leadership') }}</strong>
                <span class="ms-small ms-muted">{{ __('18+ years frontline industrial experience') }}</span>
            </div>
            <div class="ms-stack ms-stack--xs">
                <strong class="ms-h3 ms-accent-text">{{ __('3 Languages') }}</strong>
                <strong>{{ __('English · French · Arabic') }}</strong>
                <span class="ms-small ms-muted">{{ __('Multilingual workforce alignment') }}</span>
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
            <div><span class="ms-stats-band__value"><span data-count="5">5</span></span><span class="ms-stats-band__label">{{ __('Highfield accredited qualifications') }}</span></div>
            <div><span class="ms-stats-band__value"><span data-count="3">3</span></span><span class="ms-stats-band__label">{{ __('training languages') }}</span></div>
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
            <div class="ms-card ms-card--ink ms-stack ms-advisory-card" data-reveal>
                <span class="ms-eyebrow">{{ __('Corporate HSE advisory') }}</span>
                <h3 class="ms-h3">{{ __('Custom programs for your site') }}</h3>
                <ul class="ms-ticks">
                    <li><x-icon name="check" />{{ __('Site-specific safety inductions and toolbox talk campaigns') }}</li>
                    <li><x-icon name="check" />{{ __('Bespoke corporate training packages designed around client Safe Work Procedures (SWPs) and PPE matrices') }}</li>
                </ul>
                <a href="{{ localized_route('reserve', ['type' => 'private_session']) }}" class="ms-btn ms-btn--primary ms-mt-auto">{{ __('Request a private session') }}</a>
            </div>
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

{{-- About, mission, vision, values --}}
<section class="ms-section" id="about">
    <div class="ms-container ms-split ms-split--top">
        <div class="ms-stack ms-stack--lg" data-reveal>
            <span class="ms-eyebrow">{{ __('About Maurisafe Training') }}</span>
            <h2 class="ms-display ms-h2">{{ __('Bridging global safety frameworks with local operational realities') }}</h2>
            <div class="ms-prose">
                <p>{{ __('Founded in April 2025 and headquartered in Nouakchott, Maurisafe Training is a specialized Occupational Health, Safety, and Environment (HSE) training provider dedicated to elevating workplace safety standards across Mauritania.') }}</p>
                <p>{{ __('Operating as an approved Highfield Qualifications international training center, Maurisafe equips workforces across high-risk industries with practical, life-saving competencies.') }}</p>
            </div>
        </div>
        <div class="ms-stack">
            <div class="ms-card ms-mission" data-reveal>
                <span class="ms-eyebrow">{{ __('Our mission') }}</span>
                <h3 class="ms-h3">{{ __('Protect Lives & Elevate Standards') }}</h3>
                <p class="ms-muted">{{ __('Deliver practical, internationally accredited HSE training and technical consultancy that turn awareness into operational excellence.') }}</p>
            </div>
            <div class="ms-card ms-mission" data-reveal>
                <span class="ms-eyebrow">{{ __('Our vision') }}</span>
                <h3 class="ms-h3">{{ __('Mauritania’s Safety Benchmark') }}</h3>
                <p class="ms-muted">{{ __('Be the most trusted, innovative safety partner empowering organizations across Mauritania to achieve zero-harm workplaces.') }}</p>
            </div>
        </div>
    </div>
    <div class="ms-container">
        <ul class="ms-values" data-reveal>
            @foreach ([
                [__('Integrity & Quality'), __('Strict international quality assurance and ethical standards in every assessment and certification.')],
                [__('Practical Impact'), __('Hands-on, behavior-based learning that workers can immediately apply on site.')],
                [__('Prevention First'), __('Proactive hazard identification and a non-punitive safety culture where every worker takes ownership of safety.')],
                [__('Adaptability'), __('Flexible training tailored to client schedules, site environments, and operational risks.')],
            ] as [$value, $text])
                <li><strong>{{ $value }}</strong><span>{{ $text }}</span></li>
            @endforeach
        </ul>
    </div>
</section>

@include('site.partials.cta-band')
@endsection
