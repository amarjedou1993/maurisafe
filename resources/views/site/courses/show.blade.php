@extends('layouts.site', ['active' => 'courses'])

@section('title', $t->meta_title ?: $t->title)
@section('description', $t->meta_description ?: $t->summary)

@if ($preview)
    @section('noindex', true)
@endif

@php($next = $sessions->first())
@php($cta = $t->cta_label ?: __('Request a private session'))

@section('actionbar')
    @if ($next)
        <a href="{{ localized_route('reserve', ['session' => $next->id]) }}" class="ms-actionbar__main">
            <span class="ms-actionbar__stack"><span>{{ __('Reserve a seat') }}</span><small>{{ $next->dateLabel() }}</small></span>
            <x-icon name="arrow-right" class="ms-flip-rtl" />
        </a>
    @else
        <a href="{{ localized_route('reserve', ['type' => 'private_session', 'course' => $course->slug]) }}" class="ms-actionbar__main">{{ __('Request this course') }} <x-icon name="arrow-right" class="ms-flip-rtl" /></a>
    @endif
@endsection

@section('content')
@if ($preview)
    <div class="ms-preview-bar" role="status">
        <div class="ms-container ms-preview-bar__inner">
            <span><x-icon name="eye" />{{ __('Preview: this course is not on the public site. Only signed-in staff can see this page.') }}</span>
            <a href="{{ route('admin.courses.edit', $course) }}">{{ __('Back to editing') }}</a>
        </div>
    </div>
@endif
<section class="ms-hero ms-hero--photo ms-hero--course">
    <x-photo :name="'course-'.$course->slug" :src="$course->image_path ? $course->imageUrl() : null" class="ms-hero__media" :eager="true" :icon="$course->icon()" />
    <div class="ms-hero__scrim" aria-hidden="true"></div>
    <div class="ms-container ms-stack ms-hero--course__inner">
        @include('site.partials.breadcrumbs', ['crumbs' => [
            __('Home') => localized_route('home'),
            __('Training') => localized_route('courses.index'),
            $t->title => null,
        ]])
        <div class="ms-cluster ms-rise ms-delay-1">
            @include('site.partials.badge', ['course' => $course])
        </div>
        <h1 class="ms-display ms-h1 ms-hero__title ms-rise ms-delay-2">{{ $t->title }}</h1>
        @if ($t->summary)<p class="ms-lead ms-rise ms-delay-3">{{ $t->summary }}</p>@endif
        @if ($course->accreditation === \App\Enums\Accreditation::Highfield)
            <x-highfield-badge :light="true" class="ms-highfield--hero ms-rise ms-delay-4" />
        @endif
    </div>
</section>

@php($glance = $t->awarding_body || $t->assessment || $t->delivery_options)
<section class="ms-facts" aria-labelledby="glance-title">
    <div class="ms-container">
        <h2 id="glance-title" class="{{ $glance ? 'ms-facts__title' : 'ms-visually-hidden' }}">{{ __('Course at a glance') }}</h2>
        <dl class="ms-facts__grid">
            @if ($glance)
                @if ($t->awarding_body)
                    <div><dt>{{ __('Awarding body') }}</dt><dd>{{ $t->awarding_body }}</dd></div>
                @endif
                @if ($course->durationLabel() || $t->duration_text)
                    <div><dt>{{ __('Duration') }}</dt><dd>{{ $t->duration_text ?: $course->durationLabel() }}</dd></div>
                @endif
                @if ($t->assessment)
                    <div><dt>{{ __('Assessment') }}</dt><dd>{{ $t->assessment }}</dd></div>
                @endif
                @if ($t->delivery_options)
                    <div><dt>{{ __('Delivery options') }}</dt><dd>{{ $t->delivery_options }}</dd></div>
                @endif
            @else
                @if ($course->durationLabel() || $t->duration_text)
                    <div><dt>{{ __('Duration') }}</dt><dd>{{ $t->duration_text ?: $course->durationLabel() }}</dd></div>
                @endif
                <div><dt>{{ __('Format') }}</dt><dd>{{ __('In Nouakchott or on your site') }}</dd></div>
                @if ($t->certification)
                    <div><dt>{{ __('Certification') }}</dt><dd>{{ $t->certification }}</dd></div>
                @endif
                <div><dt>{{ __('Languages') }}</dt><dd>{{ __('Arabic · English') }}</dd></div>
            @endif
        </dl>
    </div>
</section>

<div class="ms-container ms-section">
    <div class="ms-with-aside">
        <div class="ms-with-aside__main">
            @if ($t->overview)
                <section class="ms-stack" data-reveal>
                    <h2 class="ms-title">{{ __('About the course') }}</h2>
                    <div class="ms-prose">
                        @foreach (preg_split('/\n\s*\n/', trim($t->overview)) as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($t->target_audience)
                <section class="ms-stack" data-reveal>
                    <h2 class="ms-title">{{ __('Who should attend') }}</h2>
                    <p class="ms-prose">{{ $t->target_audience }}</p>
                </section>
            @endif

            @if ($t->modules)
                <section class="ms-stack" data-reveal>
                    <h2 class="ms-title">{{ __('Course highlights') }}</h2>
                    <ol class="ms-num-cards">
                        @foreach ($t->modules as $i => $module)
                            <li class="ms-card ms-card--interactive ms-stack ms-stack--xs">
                                <span class="ms-num-cards__n" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                                <h3 class="ms-h4">{{ $module['title'] ?? '' }}</h3>
                                @if (! empty($module['description']))<p class="ms-small ms-muted">{{ $module['description'] }}</p>@endif
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            @if ($t->objectives)
                <section class="ms-stack" data-reveal>
                    <h2 class="ms-title">{{ __('What you will learn') }}</h2>
                    <ul class="ms-checklist">
                        @foreach ($t->objectives as $item)
                            <li><x-icon name="check" />{{ $item }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($t->practical_skills)
                <section class="ms-stack" data-reveal>
                    <h2 class="ms-title">{{ __('Practical skills covered') }}</h2>
                    <ul class="ms-checklist">
                        @foreach ($t->practical_skills as $item)
                            <li><x-icon name="check" />{{ $item }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="ms-stack" id="sessions" data-reveal>
                <h2 class="ms-title">{{ __('Upcoming sessions') }}</h2>
                <div class="ms-session-list">
                    @forelse ($sessions as $session)
                        <div class="ms-session-list__row">
                            <div class="ms-session-list__info">
                                <strong><time datetime="{{ $session->starts_on->toDateString() }}">{{ $session->dateLabel() }}</time></strong>
                                <span class="ms-badge">{{ $session->language->label() }}</span>
                                <span class="ms-muted ms-small"><x-icon name="map-pin" />{{ $session->placeLabel() }}</span>
                            </div>
                            <a href="{{ localized_route('reserve', ['session' => $session->id]) }}" class="ms-btn ms-btn--reserve ms-btn--sm">
                                {{ __('Reserve seat') }}<span class="ms-visually-hidden">: {{ $session->dateLabel() }}</span>
                            </a>
                        </div>
                    @empty
                        <div class="ms-session-list__row ms-muted">{{ __('No public dates are open for this course right now. Ask us for the next one, or book a private session.') }}</div>
                    @endforelse
                    <div class="ms-session-list__foot">
                        {{ __('Need custom dates for your team?') }}
                        <a href="{{ localized_route('reserve', ['type' => 'private_session', 'course' => $course->slug]) }}">{{ $cta }}</a>
                    </div>
                </div>
            </section>

            @include('site.partials.course-faq')
        </div>

        <aside class="ms-with-aside__side">
            <div class="ms-booking-card ms-rise ms-delay-4">
                <div class="ms-stack ms-booking-card__body">
                    @if ($next)
                        <span class="ms-eyebrow">{{ __('Next session') }}</span>
                        <div class="ms-stack ms-stack--xs">
                            <span class="ms-booking-card__date">{{ $next->dateLabel() }}</span>
                            <span class="ms-muted ms-small">{{ $next->placeLabel() }} · {{ $next->language->label() }}@if ($course->durationLabel()) · {{ $course->durationLabel() }}@endif</span>
                        </div>
                        <div class="ms-booking-card__price">
                            @if ($next->feeLabel())
                                <strong>{{ $next->feeLabel() }}</strong> <span class="ms-small ms-muted">{{ __('per participant') }}</span>
                            @else
                                <strong>{{ __('Price on request') }}</strong>
                            @endif
                        </div>
                        <a href="{{ localized_route('reserve', ['session' => $next->id]) }}" class="ms-btn ms-btn--primary ms-btn--block">{{ __('Reserve a seat') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></a>
                    @else
                        <span class="ms-eyebrow">{{ __('Next session') }}</span>
                        <p class="ms-muted">{{ __('New dates are being scheduled. Leave your details and we will call you.') }}</p>
                        <a href="{{ localized_route('reserve', ['type' => 'private_session', 'course' => $course->slug]) }}" class="ms-btn ms-btn--primary ms-btn--block">{{ $t->cta_label ?: __('Request this course') }}</a>
                    @endif
                    @if ($next && $t->cta_label)
                        <a href="{{ localized_route('reserve', ['type' => 'private_session', 'course' => $course->slug]) }}" class="ms-btn ms-btn--ink ms-btn--block ms-btn--wrap">{{ $t->cta_label }}</a>
                    @endif
                    <a href="{{ config('maurisafe.contact.whatsapp') }}" class="ms-btn ms-btn--outline ms-btn--block" rel="noopener" target="_blank"><x-icon name="whatsapp" />{{ __('Ask on WhatsApp') }}</a>
                </div>
                <div class="ms-booking-card__team">
                    <strong>{{ __('Training a team?') }}</strong>
                    <span class="ms-small">{{ __('We run this course on-site, built around your Safe Work Procedures.') }}</span>
                    <a href="{{ localized_route('reserve', ['type' => 'private_session', 'course' => $course->slug]) }}" class="ms-small">{{ $cta }}</a>
                </div>
            </div>
        </aside>
    </div>
</div>

@if ($others->isNotEmpty())
    <section class="ms-section ms-section--alt">
        <div class="ms-container ms-stack ms-stack--lg">
            <h2 class="ms-display ms-h2" data-reveal>{{ __('Other courses') }}</h2>
            <div class="ms-grid ms-grid--cards">
                @foreach ($others as $course)
                    @include('site.partials.course-card')
                @endforeach
            </div>
        </div>
    </section>
@endif
@endsection
