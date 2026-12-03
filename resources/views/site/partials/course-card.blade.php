<a href="{{ $course->url() }}" class="ms-card ms-card--flush ms-card--interactive ms-course-card" data-reveal>
    <div class="ms-zoom ms-course-card__media">
        <x-photo :name="'course-'.$course->slug" :src="$course->image_path ? $course->imageUrl() : null" class="ms-zoom__inner" :icon="$course->icon()" sizes="(max-width: 640px) 85vw, 33vw" />
    </div>
    <div class="ms-stack ms-stack--sm ms-card__body">
        @include('site.partials.badge', ['course' => $course])
        <h3 class="ms-h4">{{ $course->title() }}</h3>
        @if ($course->translation()->summary)
            <p class="ms-small ms-muted">{{ $course->translation()->summary }}</p>
        @endif
        <span class="ms-course-card__meta ms-small">
            @if ($course->durationLabel())<span><x-icon name="clock" />{{ $course->durationLabel() }}</span>@endif
            @if ($course->relationLoaded('upcomingSessions') && $course->upcomingSessions->isNotEmpty())
                <span><x-icon name="calendar" />{{ $course->upcomingSessions->first()->dateLabel() }}</span>
            @endif
        </span>
        <span class="ms-accent-text ms-small ms-cluster ms-course-card__more">{{ __('Learn more') }} <x-icon name="arrow-right" class="ms-card__arrow ms-flip-rtl" /></span>
    </div>
</a>
