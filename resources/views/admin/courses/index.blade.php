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
    ];
    $current = $filters['status'] ?? '';
    $other = app()->getLocale() === 'ar' ? 'en' : 'ar';
    $active = collect($filters)->except('status')->filter()->isNotEmpty();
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
        <div class="ms-tabs-row">
            <nav class="ms-tabs" aria-label="{{ __('Filter by status') }}">
                @foreach ($tabs as $value => $label)
                    <a class="ms-tabs__tab" href="{{ request()->fullUrlWithQuery(['status' => $value ?: null, 'page' => null]) }}"
                        @if ($current === $value) aria-current="page" @endif>
                        {{ $label }} <span class="ms-tabs__count">{{ $counts[$value] }}</span>
                    </a>
                @endforeach
            </nav>
            <a href="{{ route('admin.archive.index', ['type' => 'courses']) }}" class="ms-tabs-row__link"><x-icon name="archive" />{{ __('Archived') }} <span class="ms-tabs__count">{{ $archived }}</span></a>
        </div>

        <section class="ms-card ms-card--flush">
            <form method="GET" class="ms-toolbar" role="search" data-auto-submit>
                @include('admin.partials.list-keep', ['also' => ['status']])
                <div class="ms-search">
                    <x-icon name="search" />
                    <input class="ms-input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search by title or address') }}" aria-label="{{ __('Search by title or address') }}">
                </div>
                <select class="ms-select ms-toolbar__select" name="category" aria-label="{{ __('Subject') }}">
                    <option value="">{{ __('All subjects') }}</option>
                    @foreach (\App\Models\Course::CATEGORIES as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['category'] ?? null) === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
                <select class="ms-select ms-toolbar__select" name="accreditation" aria-label="{{ __('Certificate') }}">
                    <option value="">{{ __('Any certificate') }}</option>
                    @foreach (\App\Enums\Accreditation::cases() as $acc)
                        <option value="{{ $acc->value }}" @selected(($filters['accreditation'] ?? null) === $acc->value)>{{ $acc->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="ms-btn ms-btn--outline" data-auto-submit-hide>{{ __('Filter') }}</button>
                @include('admin.partials.list-clear', ['clearUrl' => route('admin.courses.index', array_filter(['status' => $current])), 'total' => $courses->total()])
            </form>

            @if ($courses->isEmpty())
                <div class="ms-empty">
                    <span class="ms-empty__icon"><x-icon name="book" /></span>
                    @if ($active || $current !== '')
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
                <table class="ms-table ms-table--people ms-dt ms-dt--courses">
                    <thead>
                        <tr>
                            @include('admin.partials.th', ['key' => 'title', 'label' => __('Course')])
                            @include('admin.partials.th', ['key' => 'status', 'label' => __('Status'), 'class' => 'ms-dt__w-status'])
                            @include('admin.partials.th', ['key' => 'next', 'label' => __('Next session'), 'class' => 'ms-dt__w-date'])
                            @include('admin.partials.th', ['key' => 'updated', 'label' => __('Last change'), 'class' => 'ms-dt__hide-md ms-dt__w-date'])
                            <th scope="col" class="ms-dt__w-arrow"><span class="ms-visually-hidden">{{ __('Open') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($courses as $course)
                            @php
                                $title = $course->title();
                                $otherTitle = $course->translations->firstWhere('locale', $other)?->title;
                                $next = $course->next_session_on ? \Illuminate\Support\Carbon::parse($course->next_session_on)->locale(app()->getLocale()) : null;
                            @endphp
                            <tr class="ms-row-link">
                                <td>
                                    <a href="{{ route('admin.courses.edit', $course) }}" class="ms-course-cell">
                                        @include('admin.courses._thumb')
                                        <span class="ms-person__meta">
                                            <span class="ms-person__name ms-truncate" title="{{ $title }}">{{ $title }}</span>
                                            @if ($otherTitle && $otherTitle !== $title)
                                                <span class="ms-course-cell__alt ms-truncate" lang="{{ $other }}" dir="{{ $other === 'ar' ? 'rtl' : 'ltr' }}">{{ $otherTitle }}</span>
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
                                <td data-label="{{ __('Next session') }}">
                                    @if ($next)
                                        <span class="ms-strong ms-block">{{ $next->translatedFormat('j M Y') }}</span>
                                        <span class="ms-small ms-faint ms-block">{{ trans_choice('{1} 1 date scheduled|[2,*] :count dates scheduled', $course->upcoming_count) }}</span>
                                    @else
                                        <span class="ms-faint">{{ __('No dates') }}</span>
                                    @endif
                                </td>
                                <td data-label="{{ __('Last change') }}" class="ms-dt__hide-md ms-muted">
                                    <time datetime="{{ $course->updated_at->toIso8601String() }}" title="{{ $course->updated_at->format('Y-m-d H:i') }}">{{ $course->updated_at->locale(app()->getLocale())->diffForHumans() }}</time>
                                </td>
                                <td class="ms-row-link__arrow"><x-icon name="chevron-right" class="ms-flip-rtl" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @include('admin.partials.pager', ['page' => $courses])
        </section>
    </div>
@endsection
