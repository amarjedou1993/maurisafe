@extends('layouts.site', ['active' => 'courses'])

@section('title', $t->meta_title ?: $t->title)
@section('description', $t->meta_description ?: $t->summary)

@php($next = $sessions->first())

@section('content')
<section class="ms-hero ms-hero--photo ms-hero--course">
    <x-photo :name="'course-'.$course->slug" :src="$course->imageUrl()" class="ms-hero__media" :eager="true" :icon="$course->icon()" />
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
    </div>
</section>

<section class="ms-facts" aria-label="{{ __('Key facts') }}">
    <dl class="ms-container ms-facts__grid">
        @if ($course->durationLabel() || $t->duration_text)
            <div><dt>{{ __('Duration') }}</dt><dd>{{ $t->duration_text ?: $course->durationLabel() }}</dd></div>
        @endif
        <div><dt>{{ __('Format') }}</dt><dd>{{ __('In Nouakchott or on your site') }}</dd></div>
        @if ($t->certification)
            <div><dt>{{ __('Certification') }}</dt><dd>{{ $t->certification }}</dd></div>
        @endif
        <div><dt>{{ __('Languages') }}</dt><dd>{{ __('English · French · Arabic') }}</dd></div>
    </dl>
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
                    <h2 class="ms-title">{{ __('Learning outcomes') }}</h2>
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
                            <a href="{{ localized_route('reserve', ['session' => $session->id]) }}" class="ms-btn ms-btn--primary ms-btn--sm">
                                {{ __('Reserve seat') }}<span class="ms-visually-hidden">: {{ $session->dateLabel() }}</span>
                            </a>
                        </div>
                    @empty
                        <div class="ms-session-list__row ms-muted">{{ __('No public dates are open for this course right now. Ask us for the next one, or book a private session.') }}</div>
                    @endforelse
                    <div class="ms-session-list__foot">
                        {{ __('Need custom dates for your team?') }}
                        <a href="{{ localized_route('reserve', ['type' => 'private_session', 'course' => $course->slug]) }}">{{ __('Request a private session') }}</a>
                    </div>
                </div>
            </section>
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
                        <a href="{{ localized_route('reserve', ['type' => 'private_session', 'course' => $course->slug]) }}" class="ms-btn ms-btn--primary ms-btn--block">{{ __('Request this course') }}</a>
                    @endif
                    <a href="{{ config('maurisafe.contact.whatsapp') }}" class="ms-btn ms-btn--outline ms-btn--block" rel="noopener" target="_blank"><x-icon name="whatsapp" />{{ __('Ask on WhatsApp') }}</a>
                </div>
                <div class="ms-booking-card__team">
                    <strong>{{ __('Training a team?') }}</strong>
                    <span class="ms-small">{{ __('We run this course on-site, built around your Safe Work Procedures.') }}</span>
                    <a href="{{ localized_route('reserve', ['type' => 'private_session', 'course' => $course->slug]) }}" class="ms-small">{{ __('Request a private session') }}</a>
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
