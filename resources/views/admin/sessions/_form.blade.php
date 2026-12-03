{{-- Shared by "Schedule a session" and "Edit session". Needs $session and $courses. --}}
@php
    $languages = \App\Enums\TrainingLanguage::offered();
    if ($session->language && ! in_array($session->language, $languages, true)) {
        $languages[] = $session->language; // an older session taught in French
    }
    $lang = old('language', $session->language?->value);
    $mode = old('delivery_mode', $session->delivery_mode?->value);
    $pricing = old('pricing', $session->exists && $session->fee_amount !== null ? 'fixed' : 'on_request');
    $public = (string) old('is_public', $session->is_public ? '1' : '0');
    $status = old('status', $session->status?->value);
    $feeValue = old('fee_amount', $session->fee_amount !== null ? rtrim(rtrim((string) $session->fee_amount, '0'), '.') : '');
@endphp

@if ($errors->any())
    <div class="ms-form-section ms-form-section--alert">
        <div class="ms-alert ms-alert--danger" role="alert"><x-icon name="alert" />
            <div>{{ trans_choice('{1} One field needs attention.|[2,*] :count fields need attention.', count($errors->all())) }}</div>
        </div>
    </div>
@endif

<section class="ms-form-section" aria-labelledby="s-when">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="s-when"><span class="ms-form-section__n">1</span>{{ __('Course and dates') }}</h2>
    </div>
    <div class="ms-field @error('course_id') ms-field--error @enderror">
        <label class="ms-label" for="course_id">{{ __('Course') }}</label>
        <select class="ms-select" id="course_id" name="course_id" required @error('course_id') aria-invalid="true" aria-describedby="course_id-error" @enderror>
            <option value="">{{ __('Choose a course') }}</option>
            @foreach ($courses as $course)
                <option value="{{ $course->id }}" @selected((int) old('course_id', $session->course_id) === $course->id)>
                    {{ $course->title() }}@if ($course->status !== \App\Enums\CourseStatus::Published) ({{ $course->status->label() }})@endif
                </option>
            @endforeach
        </select>
        <x-field-error name="course_id" />
    </div>
    <div class="ms-grid-fields">
        <div class="ms-field @error('starts_on') ms-field--error @enderror">
            <label class="ms-label" for="starts_on">{{ __('First day') }}</label>
            <input class="ms-input" type="date" id="starts_on" name="starts_on" value="{{ old('starts_on', $session->starts_on?->toDateString()) }}" required dir="ltr"
                @error('starts_on') aria-invalid="true" aria-describedby="starts_on-error" @enderror>
            <x-field-error name="starts_on" />
        </div>
        <div class="ms-field @error('ends_on') ms-field--error @enderror">
            <label class="ms-label" for="ends_on">{{ __('Last day') }} <span class="ms-optional">{{ __('optional') }}</span></label>
            <input class="ms-input" type="date" id="ends_on" name="ends_on" data-dp-after="starts_on" value="{{ old('ends_on', $session->ends_on?->toDateString()) }}" dir="ltr"
                @error('ends_on') aria-invalid="true" aria-describedby="ends_on-error" @enderror>
            <span class="ms-hint">{{ __('Only for courses over several days.') }}</span>
            <x-field-error name="ends_on" />
        </div>
        <div class="ms-field @error('start_time') ms-field--error @enderror">
            <label class="ms-label" for="start_time">{{ __('Starts at') }} <span class="ms-optional">{{ __('optional') }}</span></label>
            <input class="ms-input" type="time" id="start_time" name="start_time" value="{{ old('start_time', $session->start_time ? substr((string) $session->start_time, 0, 5) : '') }}" dir="ltr">
            <x-field-error name="start_time" />
        </div>
    </div>
</section>

<section class="ms-form-section" aria-labelledby="s-where">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="s-where"><span class="ms-form-section__n">2</span>{{ __('Language and place') }}</h2>
    </div>
    <fieldset class="ms-fieldset ms-stack ms-stack--sm">
        <legend class="ms-label">{{ __('Taught in') }}</legend>
        <div class="ms-segmented">
            @foreach ($languages as $language)
                <label class="ms-segmented__item"><input type="radio" name="language" value="{{ $language->value }}" @checked($lang === $language->value) required><span>{{ $language->label() }}</span></label>
            @endforeach
        </div>
        <x-field-error name="language" />
    </fieldset>
    <fieldset class="ms-fieldset ms-stack ms-stack--sm">
        <legend class="ms-label">{{ __('Where') }}</legend>
        <div class="ms-choices ms-choices--3">
            @foreach (\App\Enums\DeliveryMode::cases() as $case)
                <label class="ms-choice">
                    <input type="radio" name="delivery_mode" value="{{ $case->value }}" @checked($mode === $case->value) required>
                    <span class="ms-choice__title ms-choice__title--icon"><x-icon :name="$case->icon()" />{{ $case->label() }}</span>
                </label>
            @endforeach
        </div>
        <x-field-error name="delivery_mode" />
    </fieldset>
    <div class="ms-grid-fields ms-grid-fields--2">
        <div class="ms-field @error('location') ms-field--error @enderror">
            <label class="ms-label" for="location">{{ __('Venue') }} <span class="ms-optional">{{ __('optional') }}</span></label>
            <input class="ms-input" id="location" name="location" value="{{ old('location', $session->location) }}" maxlength="255" dir="auto" placeholder="{{ __('Maurisafe training centre') }}">
            <x-field-error name="location" />
        </div>
        <div class="ms-field @error('city') ms-field--error @enderror">
            <label class="ms-label" for="city">{{ __('City') }}</label>
            <input class="ms-input" id="city" name="city" value="{{ old('city', $session->city) }}" maxlength="80" dir="auto" placeholder="Nouakchott">
            <span class="ms-hint">{{ __('Shown on the public site. Online sessions show “Online”.') }}</span>
            <x-field-error name="city" />
        </div>
    </div>
</section>

<section class="ms-form-section" aria-labelledby="s-seats">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="s-seats"><span class="ms-form-section__n">3</span>{{ __('Seats and price') }}</h2>
    </div>
    <div class="ms-field ms-field--narrow @error('capacity') ms-field--error @enderror">
        <label class="ms-label" for="capacity">{{ __('Seats') }} <span class="ms-optional">{{ __('optional') }}</span></label>
        <input class="ms-input" type="number" id="capacity" name="capacity" value="{{ old('capacity', $session->capacity) }}" min="1" max="999" step="1" inputmode="numeric" dir="ltr">
        <span class="ms-hint">{{ __('Used to show how full the session is.') }}</span>
        <x-field-error name="capacity" />
    </div>
    <fieldset class="ms-fieldset ms-stack ms-stack--sm ms-pricing">
        <legend class="ms-label">{{ __('Price shown on the site') }}</legend>
        <div class="ms-segmented">
            <label class="ms-segmented__item"><input type="radio" name="pricing" value="on_request" @checked($pricing === 'on_request')><span>{{ __('Price on request') }}</span></label>
            <label class="ms-segmented__item"><input type="radio" name="pricing" value="fixed" @checked($pricing === 'fixed')><span>{{ __('Fixed fee') }}</span></label>
        </div>
        <div class="ms-fee" data-for-pricing="fixed">
            <div class="ms-field @error('fee_amount') ms-field--error @enderror">
                <label class="ms-label" for="fee_amount">{{ __('Fee per participant') }}</label>
                <input class="ms-input" type="number" id="fee_amount" name="fee_amount" value="{{ $feeValue }}" min="0" step="any" inputmode="decimal" dir="ltr"
                    @error('fee_amount') aria-invalid="true" aria-describedby="fee_amount-error" @enderror>
                <x-field-error name="fee_amount" />
            </div>
            <div class="ms-field">
                <label class="ms-label" for="currency">{{ __('Currency') }}</label>
                <select class="ms-select" id="currency" name="currency">
                    @foreach (\App\Http\Controllers\Admin\SessionController::CURRENCIES as $currency)
                        <option value="{{ $currency }}" @selected(old('currency', $session->currency ?: 'MRU') === $currency)>{{ __($currency) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </fieldset>
</section>

<section class="ms-form-section" aria-labelledby="s-who">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="s-who"><span class="ms-form-section__n">4</span>{{ __('Who can see it') }}</h2>
    </div>
    <fieldset class="ms-fieldset">
        <legend class="ms-visually-hidden">{{ __('Visibility') }}</legend>
        <div class="ms-choices">
            <label class="ms-choice">
                <input type="radio" name="is_public" value="1" @checked($public === '1')>
                <span class="ms-choice__title ms-choice__title--icon"><x-icon name="globe" />{{ __('Public') }}</span>
                <span class="ms-choice__text">{{ __('Listed on the course page and in “Courses and dates”. Anyone can ask for a seat.') }}</span>
            </label>
            <label class="ms-choice">
                <input type="radio" name="is_public" value="0" @checked($public === '0')>
                <span class="ms-choice__title ms-choice__title--icon"><x-icon name="lock" />{{ __('Private') }}</span>
                <span class="ms-choice__text">{{ __('For one client’s team. Never shown on the public site.') }}</span>
            </label>
        </div>
        <x-field-error name="is_public" />
    </fieldset>
</section>

<section class="ms-form-section" aria-labelledby="s-office">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="s-office"><span class="ms-form-section__n">5</span>{{ __('For the office') }}</h2>
        <p class="ms-small ms-muted">{{ __('Never shown on the public site.') }}</p>
    </div>
    @if ($session->exists)
        <fieldset class="ms-fieldset ms-stack ms-stack--sm">
            <legend class="ms-label">{{ __('Status') }}</legend>
            <div class="ms-segmented ms-segmented--wrap">
                @foreach (\App\Enums\SessionStatus::cases() as $case)
                    <label class="ms-segmented__item"><input type="radio" name="status" value="{{ $case->value }}" @checked($status === $case->value)><span>{{ $case->label() }}</span></label>
                @endforeach
            </div>
            <span class="ms-hint">{{ __('A cancelled session leaves the site at once. Its requests stay linked to it.') }}</span>
            <x-field-error name="status" />
        </fieldset>
    @endif
    <div class="ms-grid-fields ms-grid-fields--2">
        <div class="ms-field @error('reference') ms-field--error @enderror">
            <label class="ms-label" for="reference">{{ __('Reference') }} <span class="ms-optional">{{ __('optional') }}</span></label>
            <input class="ms-input" id="reference" name="reference" value="{{ old('reference', $session->reference) }}" maxlength="40" dir="ltr" placeholder="FA-2027-01" autocomplete="off">
            <x-field-error name="reference" />
        </div>
        <div class="ms-field @error('instructor_name') ms-field--error @enderror">
            <label class="ms-label" for="instructor_name">{{ __('Instructor') }} <span class="ms-optional">{{ __('optional') }}</span></label>
            <input class="ms-input" id="instructor_name" name="instructor_name" value="{{ old('instructor_name', $session->instructor_name) }}" maxlength="255" dir="auto">
            <x-field-error name="instructor_name" />
        </div>
    </div>
    <div class="ms-field @error('notes') ms-field--error @enderror">
        <label class="ms-label" for="notes">{{ __('Internal notes') }} <span class="ms-optional">{{ __('optional') }}</span></label>
        <textarea class="ms-textarea ms-textarea--short" id="notes" name="notes" rows="3" maxlength="5000" dir="auto">{{ old('notes', $session->notes) }}</textarea>
        <x-field-error name="notes" />
    </div>
</section>
