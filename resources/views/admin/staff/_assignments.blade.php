{{-- A reviewer's scope: whole courses or single sessions. Needs $member, $assignments, $assignCourses, $assignSessions, $reviewStats. --}}
<section class="ms-card ms-card--flush" id="assignments" aria-labelledby="assign-title">
    <div class="ms-card__head">
        <div class="ms-card__titles">
            <h2 class="ms-card__title" id="assign-title"><x-icon name="clipboard" />{{ __('What they review') }}</h2>
            <p class="ms-card__sub">{{ __('They see only the passed trainees of these courses or sessions, nothing else.') }}</p>
        </div>
        <dl class="ms-rv-mini">
            <div><dt>{{ __('Reviews') }}</dt><dd>{{ $reviewStats['reviews'] }}</dd></div>
            <div><dt>{{ __('Queries') }}</dt><dd>{{ $reviewStats['queries'] }}</dd></div>
        </dl>
    </div>

    @error('assignment')
        <div class="ms-alert ms-alert--danger ms-card__alert" role="alert"><x-icon name="alert" /><div>{{ $message }}</div></div>
    @enderror

    @if ($assignments->isEmpty())
        <div class="ms-empty ms-empty--compact">
            <span class="ms-empty__icon"><x-icon name="book" /></span>
            <h3>{{ __('Nothing assigned yet') }}</h3>
            <p>{{ __(':name sees an empty portal until you give them a course or a session below.', ['name' => Str::before($member->name, ' ')]) }}</p>
        </div>
    @else
        <ul class="ms-rv-scope">
            @foreach ($assignments as $a)
                <li class="ms-rv-scope__item">
                    <span class="ms-rv-scope__icon"><x-icon :name="$a->isWholeCourse() ? 'book' : 'calendar'" /></span>
                    <div class="ms-rv-scope__main">
                        <strong class="ms-truncate">{{ $a->courseModel()?->title() ?? __('Deleted course') }}</strong>
                        <span class="ms-small ms-faint">
                            {{ $a->isWholeCourse() ? __('Every session, past and future') : __('Only the session of :date', ['date' => $a->session?->dateLabel()]) }}
                            · {{ __('added :time', ['time' => $a->created_at->locale(app()->getLocale())->diffForHumans()]) }}@if ($a->assigner) {{ __('by :name', ['name' => $a->assigner->name]) }}@endif
                        </span>
                    </div>
                    <form method="POST" action="{{ route('admin.staff.assignments.destroy', [$member, $a]) }}" data-once>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="ms-btn ms-btn--ghost ms-btn--sm" aria-label="{{ __('Remove :what', ['what' => $a->courseModel()?->title()]) }}"><x-icon name="close" />{{ __('Remove') }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($member->is_active)
        <form method="POST" action="{{ route('admin.staff.assignments.store', $member) }}" class="ms-rv-add" data-once>
            @csrf
            <label class="ms-visually-hidden" for="assign-target">{{ __('Course or session') }}</label>
            <select class="ms-select" id="assign-target" name="target" required>
                <option value="">{{ __('Choose a course or a single session…') }}</option>
                @if ($assignCourses->isNotEmpty())
                    <optgroup label="{{ __('Whole course (every session)') }}">
                        @foreach ($assignCourses as $c)
                            <option value="course:{{ $c->id }}">{{ $c->title() }}</option>
                        @endforeach
                    </optgroup>
                @endif
                @if ($assignSessions->isNotEmpty())
                    <optgroup label="{{ __('One session with an exam') }}">
                        @foreach ($assignSessions as $s)
                            <option value="session:{{ $s->id }}">{{ $s->course?->title() }} · {{ $s->dateLabel() }}@if ($s->reference) · {{ $s->reference }}@endif</option>
                        @endforeach
                    </optgroup>
                @endif
            </select>
            <button type="submit" class="ms-btn ms-btn--primary"><x-icon name="plus" />{{ __('Give access') }}</button>
        </form>
    @endif
</section>
