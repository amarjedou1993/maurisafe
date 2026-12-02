@extends('layouts.site', ['active' => 'courses'])

@section('title', __('Training courses and dates'))
@section('description', __('All Maurisafe safety courses in Nouakchott: Highfield accredited first aid, fire safety, work at height, confined space and more, with upcoming public dates.'))

@section('content')
@include('site.partials.page-hero', [
    'crumbs' => [__('Home') => localized_route('home'), __('Training') => null],
    'eyebrow' => __('Training programs'),
    'title' => __('Training courses'),
    'lead' => __('Structured, competency-based programs for frontline workers, supervisors, and management. Join a public session or bring a course to your site.'),
])

<section class="ms-section" id="calendar">
    <div class="ms-container ms-stack ms-stack--lg">
        <div class="ms-section-head" data-reveal>
            <div class="ms-stack">
                <span class="ms-eyebrow">{{ __('Public courses') }}</span>
                <h2 class="ms-display ms-h2">{{ __('Upcoming Public Courses in Nouakchott') }}</h2>
            </div>
            <a href="{{ localized_route('reserve', ['type' => 'private_session']) }}" class="ms-btn ms-btn--outline">{{ __('Need custom dates?') }}</a>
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

<section class="ms-section ms-section--alt">
    <div class="ms-container ms-stack ms-stack--lg">
        <div class="ms-stack" data-reveal>
            <span class="ms-eyebrow">{{ __('All courses') }}</span>
            <h2 class="ms-display ms-h2">{{ __('International accredited qualifications') }}</h2>
        </div>
        <div class="ms-grid ms-grid--cards">
            @foreach ($courses as $course)
                @include('site.partials.course-card')
            @endforeach
            @include('site.partials.advisory-card')
        </div>
    </div>
</section>

@include('site.partials.cta-band')
@endsection
