@extends('layouts.app')

@section('title', __('Courses'))

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><span aria-current="page">{{ __('Courses') }}</span></li>
@endsection

@php
    $tabs = [
        '' => __('All courses'),
        'published' => __('Published'),
        'draft' => __('Drafts'),
        'archived' => __('Archived'),
    ];
    $current = $filters['status'] ?? '';
    $other = app()->getLocale() === 'ar' ? 'en' : 'ar';
@endphp

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Courses') }}</h1>
            <p class="ms-page__lede">{{ __('What the public course pages say, in English and Arabic. A course appears on the site as soon as it is published.') }}</p>
        </div>
        <div class="ms-cluster">
            <a href="{{ localized_route('courses.index') }}" class="ms-btn ms-btn--outline" target="_blank" rel="noopener"><x-icon name="globe" />{{ __('View on the site') }}</a>
            <a href="{{ route('admin.courses.create') }}" class="ms-btn ms-btn--primary"><x-icon name="plus" />{{ __('Add a course') }}</a>
        </div>
    </header>

    <div class="ms-stack">
        <nav class="ms-tabs" aria-label="{{ __('Filter by status') }}">
            @foreach ($tabs as $value => $label)
                <a class="ms-tabs__tab" href="{{ route('admin.courses.index', array_filter(['status' => $value, 'q' => $filters['q'] ?? null])) }}"
                    @if ($current === $value) aria-current="page" @endif>
                    {{ $label }} <span class="ms-tabs__count">{{ $counts[$value] }}</span>
                </a>
            @endforeach
        </nav>

        <section class="ms-card ms-card--flush">
            <form method="GET" class="ms-toolbar" role="search" data-auto-submit>
                @if ($current !== '')<input type="hidden" name="status" value="{{ $current }}">@endif
                <div class="ms-search">
                    <x-icon name="search" />
                    <input class="ms-input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search by title or address') }}" aria-label="{{ __('Search by title or address') }}">
                </div>
                <button type="submit" class="ms-btn ms-btn--outline" data-auto-submit-hide>{{ __('Filter') }}</button>
            </form>

            @if ($courses->isEmpty())
                <div class="ms-empty">
                    <span class="ms-empty__icon"><x-icon name="book" /></span>
                    @if (($filters['q'] ?? null) || $current !== '')
                        <h3>{{ __('No course matches') }}</h3>
                        <p>{{ __('Try another word or status.') }}</p>
                        <a href="{{ route('admin.courses.index') }}" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Show all courses') }}</a>
                    @else
                        <h3>{{ __('No courses yet') }}</h3>
                        <p>{{ __('Add the first course. It stays a draft until you publish it.') }}</p>
                        <a href="{{ route('admin.courses.create') }}" class="ms-btn ms-btn--primary ms-btn--sm"><x-icon name="plus" />{{ __('Add a course') }}</a>
                    @endif
                </div>
            @else
                <div class="ms-table-wrap">
                    <table class="ms-table ms-table--people ms-table--courses">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('Course') }}</th>
                                <th scope="col">{{ __('Status') }}</th>
                                <th scope="col">{{ __('Next session') }}</th>
                                <th scope="col">{{ __('Last change') }}</th>
                                <th scope="col"><span class="ms-visually-hidden">{{ __('Open') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($courses as $course)
                                @php
                                    $title = $course->title();
                                    $otherTitle = $course->translations->firstWhere('locale', $other)?->title;
                                    $next = $course->next_session_on ? \Illuminate\Support\Carbon::parse($course->next_session_on)->locale(app()->getLocale()) : null;
                                @endphp
                                <tr class="ms-row-link @if ($course->status === \App\Enums\CourseStatus::Archived) is-muted @endif">
                                    <td>
                                        <a href="{{ route('admin.courses.edit', $course) }}" class="ms-course-cell">
                                            @include('admin.courses._thumb')
                                            <span class="ms-person__meta">
                                                <span class="ms-person__name">{{ $title }}</span>
                                                @if ($otherTitle && $otherTitle !== $title)
                                                    <span class="ms-course-cell__alt" lang="{{ $other }}" dir="{{ $other === 'ar' ? 'rtl' : 'ltr' }}">{{ $otherTitle }}</span>
                                                @else
                                                    <span class="ms-course-cell__alt ms-course-cell__alt--missing">{{ $other === 'ar' ? __('No Arabic text yet') : __('No English text yet') }}</span>
                                                @endif
                                                <span class="ms-course-cell__meta">
                                                    @if ($course->categoryLabel())<span>{{ $course->categoryLabel() }}</span>@endif
                                                    @if ($course->durationLabel())<span>{{ $course->durationLabel() }}</span>@endif
                                                    @if ($course->accreditation)<span class="ms-badge {{ $course->accreditation->badge() }}">{{ $course->accreditation->label() }}</span>@endif
                                                </span>
                                            </span>
                                        </a>
                                    </td>
                                    <td data-label="{{ __('Status') }}">@include('admin.courses._status')</td>
                                    <td data-label="{{ __('Next session') }}" class="ms-table__nowrap">
                                        @if ($next)
                                            <span class="ms-strong">{{ $next->translatedFormat('j M Y') }}</span>
                                            <span class="ms-small ms-faint ms-block">{{ trans_choice('{1} 1 date scheduled|[2,*] :count dates scheduled', $course->upcoming_count) }}</span>
                                        @else
                                            <span class="ms-faint">{{ __('No dates') }}</span>
                                        @endif
                                    </td>
                                    <td data-label="{{ __('Last change') }}" class="ms-table__nowrap ms-muted">
                                        <time datetime="{{ $course->updated_at->toIso8601String() }}" title="{{ $course->updated_at->format('Y-m-d H:i') }}">{{ $course->updated_at->locale(app()->getLocale())->diffForHumans() }}</time>
                                    </td>
                                    <td class="ms-row-link__arrow"><x-icon name="chevron-right" class="ms-flip-rtl" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
