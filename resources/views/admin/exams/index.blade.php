@extends('layouts.app')

@section('title', __('Exams and results'))

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><span aria-current="page">{{ __('Exams and results') }}</span></li>
@endsection

@php
    $tabs = ['to_mark' => __('To mark'), 'marked' => __('Marked'), 'all' => __('All')];
    $active = collect($filters)->except('show')->filter()->isNotEmpty();
@endphp

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Exams and results') }}</h1>
            <p class="ms-page__lede">{{ __('Each session’s exam with its results sheet. Type the scores, upload the scanned papers, and pass or fail is worked out for you.') }}</p>
        </div>
    </header>

    <div class="ms-stack">
        @if ($waiting->isNotEmpty())
            <section class="ms-card ms-card--flush ms-waiting" aria-labelledby="waiting-title">
                <div class="ms-card__head">
                    <div class="ms-card__titles">
                        <h2 class="ms-card__title" id="waiting-title"><x-icon name="clock" />{{ __('Sessions with trainees but no exam yet') }}</h2>
                        <p class="ms-card__sub">{{ __('Set up the exam to get a results sheet for everyone on the list.') }}</p>
                    </div>
                </div>
                <ul class="ms-waiting__list">
                    @foreach ($waiting as $s)
                        @php $start = $s->starts_on->locale(app()->getLocale()); @endphp
                        <li class="ms-waiting__item">
                            <span class="ms-datechip" aria-hidden="true"><span class="ms-datechip__month">{{ $start->translatedFormat('M') }}</span><span class="ms-datechip__day">{{ $start->format('j') }}</span></span>
                            <span class="ms-waiting__main">
                                <a href="{{ route('admin.sessions.trainees', $s) }}" class="ms-strong ms-link-quiet ms-truncate">{{ $s->course?->title() }}</a>
                                <span class="ms-small ms-faint">{{ $s->dateLabel() }} · {{ trans_choice('{1} 1 trainee|[2,*] :count trainees', $s->enrollments_count) }}</span>
                            </span>
                            <a href="{{ route('admin.exams.create', ['session' => $s->id]) }}" class="ms-btn ms-btn--outline ms-btn--sm"><x-icon name="award" />{{ __('Set up the exam') }}</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <nav class="ms-tabs" aria-label="{{ __('Filter exams') }}">
            @foreach ($tabs as $value => $label)
                <a class="ms-tabs__tab" href="{{ request()->fullUrlWithQuery(['show' => $value === 'to_mark' ? null : $value, 'page' => null]) }}" @if ($show === $value) aria-current="page" @endif>
                    {{ $label }} <span class="ms-tabs__count @if ($value === 'to_mark' && $counts['to_mark']) ms-tabs__count--hot @endif">{{ $counts[$value] }}</span>
                </a>
            @endforeach
        </nav>

        <section class="ms-card ms-card--flush">
            <form method="GET" class="ms-toolbar" role="search" data-auto-submit aria-label="{{ __('Filter exams') }}">
                @include('admin.partials.list-keep', ['also' => ['show']])
                <div class="ms-search">
                    <x-icon name="search" />
                    <input class="ms-input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Course, reference, trainee or ID number') }}" aria-label="{{ __('Search exams') }}">
                </div>
                <select class="ms-select ms-toolbar__select" name="course" aria-label="{{ __('Course') }}">
                    <option value="">{{ __('All courses') }}</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected((int) ($filters['course'] ?? 0) === $course->id)>{{ $course->title() }}</option>
                    @endforeach
                </select>
                @include('admin.partials.date-range', ['label' => __('Exam date between')])
                <button type="submit" class="ms-btn ms-btn--outline" data-auto-submit-hide><x-icon name="filter" />{{ __('Filter') }}</button>
                @include('admin.partials.list-clear', ['clearUrl' => route('admin.exams.index', $show === 'to_mark' ? [] : ['show' => $show]), 'total' => $exams->total()])
            </form>

            @if ($exams->isEmpty())
                <div class="ms-empty">
                    <span class="ms-empty__icon"><x-icon name="award" /></span>
                    @if ($active)
                        <h3>{{ __('Nothing matches') }}</h3>
                        <p>{{ __('Try another word, course or date.') }}</p>
                    @elseif ($show === 'to_mark')
                        <h3>{{ __('All marked') }}</h3>
                        <p>{{ __('Every exam has its results. New exams are set up from a session’s Trainees tab.') }}</p>
                    @else
                        <h3>{{ __('No exams yet') }}</h3>
                        <p>{{ __('Open a session, add its trainees, then choose “Set up the exam”.') }}</p>
                        <a href="{{ route('admin.sessions.index') }}" class="ms-btn ms-btn--outline ms-btn--sm"><x-icon name="calendar" />{{ __('Go to sessions') }}</a>
                    @endif
                </div>
            @else
                <table class="ms-table ms-table--people ms-dt ms-dt--exams">
                    <thead>
                        <tr>
                            @include('admin.partials.th', ['key' => 'date', 'label' => __('Exam'), 'class' => 'ms-dt__w-when'])
                            @include('admin.partials.th', ['key' => 'course', 'label' => __('Course')])
                            <th scope="col" class="ms-dt__w-progress">{{ __('Marked') }}</th>
                            <th scope="col" class="ms-dt__w-outcome ms-dt__hide-md">{{ __('Outcome') }}</th>
                            <th scope="col" class="ms-dt__w-arrow"><span class="ms-visually-hidden">{{ __('Open') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($exams as $exam)
                            @php
                                $session = $exam->courseSession;
                                $date = $exam->exam_date->locale(app()->getLocale());
                                $total = $exam->attempts_count;
                                $done = $total > 0 && $exam->marked_count === $total;
                                $rate = $exam->sat_count ? (int) round($exam->passed_count / $exam->sat_count * 100) : null;
                            @endphp
                            <tr class="ms-row-link @if ($done) is-done @endif">
                                <td class="ms-dt__when">
                                    <a href="{{ route('admin.exams.show', $exam) }}" class="ms-dt__datecell">
                                        <span class="ms-datechip" aria-hidden="true"><span class="ms-datechip__month">{{ $date->translatedFormat('M') }}</span><span class="ms-datechip__day">{{ $date->format('j') }}</span></span>
                                        <span class="ms-person__meta">
                                            <span class="ms-strong ms-truncate">{{ $date->translatedFormat('j M Y') }}</span>
                                            <span class="ms-small ms-faint ms-truncate">{{ $exam->name() }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td data-label="{{ __('Course') }}" class="ms-dt__main">
                                    <span class="ms-person__meta">
                                        <span class="ms-person__name ms-truncate" title="{{ $session?->course?->title() }}">{{ $session?->course?->title() ?? __('Deleted course') }}</span>
                                        <span class="ms-dt__meta">
                                            <span>{{ __('Session :date', ['date' => $session?->dateLabel()]) }}</span>
                                            <span>{{ __('Out of :max, pass :pass%', ['max' => $exam->max_score, 'pass' => $exam->pass_percent]) }}</span>
                                            @if ($session?->reference)<span class="ms-mono" dir="ltr">{{ $session->reference }}</span>@endif
                                        </span>
                                    </span>
                                </td>
                                <td data-label="{{ __('Marked') }}">
                                    <span class="ms-progress-cell">
                                        <span class="ms-small"><b>{{ $exam->marked_count }}</b> / {{ $total }}
                                            @if ($done)<span class="ms-yes ms-small"><x-icon name="check-circle" /><span class="ms-visually-hidden">{{ __('All marked') }}</span></span>@endif</span>
                                        @include('admin.partials.meter', ['percent' => $total ? $exam->marked_count / $total * 100 : 0, 'tone' => $done ? 'success' : 'warning'])
                                        <span class="ms-small ms-faint">{{ trans_choice('{0} No papers yet|{1} 1 paper|[2,*] :count papers', $exam->papers_count) }}</span>
                                    </span>
                                </td>
                                <td data-label="{{ __('Outcome') }}" class="ms-dt__hide-md">
                                    @if ($rate === null)
                                        <span class="ms-faint ms-small">{{ __('No scores yet') }}</span>
                                    @else
                                        <span class="ms-cell-stack">
                                            <span class="ms-strong">{{ __(':rate% passed', ['rate' => $rate]) }}</span>
                                            <span class="ms-small ms-faint">{{ trans_choice('{0} No distinction|{1} 1 distinction|[2,*] :count distinctions', $exam->distinction_count) }}</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="ms-row-link__arrow"><x-icon name="chevron-right" class="ms-flip-rtl" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @include('admin.partials.pager', ['page' => $exams])
        </section>
    </div>
@endsection
