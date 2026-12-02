{{-- Upcoming public sessions. Expects $sessions (with course.translations). Turns into stacked cards on phones. --}}
<div class="ms-table-card">
    <table class="ms-table ms-table--roomy ms-table--stack">
        <caption class="ms-visually-hidden">{{ __('Upcoming Public Courses in Nouakchott') }}</caption>
        <thead>
            <tr>
                <th scope="col">{{ __('Course title') }}</th>
                <th scope="col">{{ __('Accreditation') }}</th>
                <th scope="col">{{ __('Next date') }}</th>
                <th scope="col">{{ __('Language') }}</th>
                <th scope="col">{{ __('Duration') }}</th>
                <th scope="col" class="ms-table__action"><span class="ms-visually-hidden">{{ __('Action') }}</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sessions as $session)
                <tr>
                    <th scope="row" class="ms-table__title"><a href="{{ $session->course->url() }}">{{ $session->course->title() }}</a></th>
                    <td data-label="{{ __('Accreditation') }}">@include('site.partials.badge', ['course' => $session->course])</td>
                    <td data-label="{{ __('Next date') }}" class="ms-table__nowrap ms-table__date">@include('site.partials.date-chip', ['date' => $session->starts_on])<time datetime="{{ $session->starts_on->toDateString() }}">{{ $session->dateLabel() }}</time></td>
                    <td data-label="{{ __('Language') }}"><span class="ms-badge">{{ $session->language->label() }}</span></td>
                    <td data-label="{{ __('Duration') }}" class="ms-table__nowrap">{{ $session->course->durationLabel() }}</td>
                    <td class="ms-table__action">
                        <a href="{{ localized_route('reserve', ['session' => $session->id]) }}" class="ms-btn ms-btn--reserve ms-btn--sm">
                            {{ __('Reserve seat') }}<span class="ms-visually-hidden">: {{ $session->course->title() }}, {{ $session->dateLabel() }}</span> <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" />
                        </a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
