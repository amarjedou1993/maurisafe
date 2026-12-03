{{-- Add a staff member: courses for a new reviewer. Needs $courses. --}}
    @if ($courses->isNotEmpty())
        {{-- Shown only while "Reviewer" is chosen (CSS :has), so a reviewer gets their courses in the same step. --}}
        <div class="ms-form-section ms-reviewer-only">
            <div class="ms-form-section__intro">
                <h2 class="ms-card__title">{{ __('What can they review?') }}</h2>
                <p class="ms-small ms-muted">{{ __('A reviewer sees only the passed trainees of these courses. You can add single sessions later from their page.') }}</p>
            </div>
            <fieldset class="ms-fieldset">
                <legend class="ms-visually-hidden">{{ __('Courses to review') }}</legend>
                <div class="ms-pick-list">
                    @foreach ($courses as $course)
                        <label class="ms-pick">
                            <input type="checkbox" name="courses[]" value="{{ $course->id }}" @checked(in_array($course->id, old('courses', [])))>
                            <span class="ms-pick__box" aria-hidden="true"><x-icon name="check" /></span>
                            <span class="ms-pick__text">{{ $course->title() }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </div>
    @endif
