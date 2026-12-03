{{-- Shared by "Add a trainee" and "Edit trainee". Needs $trainee. --}}
@php
    $idType = old('id_type', $trainee->id_type?->value ?? 'national_id');
    $field = fn (string $name) => $errors->has($name) ? 'aria-invalid=true aria-describedby='.$name.'-error' : '';
@endphp

@if ($errors->any())
    <div class="ms-form-section ms-form-section--alert">
        <div class="ms-alert ms-alert--danger" role="alert"><x-icon name="alert" />
            <div>{{ trans_choice('{1} One field needs attention.|[2,*] :count fields need attention.', count($errors->all())) }}</div>
        </div>
    </div>
@endif

<section class="ms-form-section" aria-labelledby="s-who">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="s-who"><span class="ms-form-section__n">1</span>{{ __('Who is it?') }}</h2>
        <p class="ms-small ms-muted">{{ __('Write the name exactly as on their ID: it goes on the certificate.') }}</p>
    </div>
    <div class="ms-field @error('full_name') ms-field--error @enderror">
        <label class="ms-label" for="full_name">{{ __('Full name') }}</label>
        <input class="ms-input" id="full_name" name="full_name" value="{{ old('full_name', $trainee->full_name) }}" required maxlength="255" dir="auto" autocomplete="off" data-autofocus {!! $field('full_name') !!}>
        <x-field-error name="full_name" />
    </div>
    <div class="ms-grid-fields ms-grid-fields--id">
        <div class="ms-field">
            <label class="ms-label" for="id_type">{{ __('ID document') }}</label>
            <select class="ms-select" id="id_type" name="id_type">
                @foreach (\App\Enums\IdType::cases() as $case)
                    <option value="{{ $case->value }}" @selected($idType === $case->value)>{{ $case->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="ms-field @error('id_number') ms-field--error @enderror">
            <label class="ms-label" for="id_number">{{ __('ID number') }} <span class="ms-optional">{{ __('optional') }}</span></label>
            <input class="ms-input ms-mono" id="id_number" name="id_number" value="{{ old('id_number', $trainee->id_number) }}" maxlength="60" dir="ltr" autocomplete="off" {!! $field('id_number') !!}>
            <span class="ms-hint">{{ __('Stops the same person being added twice.') }}</span>
            <x-field-error name="id_number" />
        </div>
    </div>
    <div class="ms-grid-fields">
        <div class="ms-field @error('date_of_birth') ms-field--error @enderror">
            <label class="ms-label" for="date_of_birth">{{ __('Date of birth') }} <span class="ms-optional">{{ __('optional') }}</span></label>
            <input class="ms-input" type="date" id="date_of_birth" name="date_of_birth" data-dp-view="years" data-dp-age value="{{ old('date_of_birth', $trainee->date_of_birth?->toDateString()) }}" max="{{ today()->subDay()->toDateString() }}" dir="ltr" {!! $field('date_of_birth') !!}>
            <x-field-error name="date_of_birth" />
        </div>
        <div class="ms-field @error('nationality') ms-field--error @enderror">
            <label class="ms-label" for="nationality">{{ __('Nationality') }} <span class="ms-optional">{{ __('optional') }}</span></label>
            <input class="ms-input" id="nationality" name="nationality" value="{{ old('nationality', $trainee->nationality) }}" maxlength="60" dir="auto" list="nationalities">
            <datalist id="nationalities">
                @foreach (['Mauritanian', 'Senegalese', 'Malian', 'Moroccan', 'Algerian', 'Tunisian', 'French'] as $n)<option value="{{ $n }}">@endforeach
            </datalist>
            <x-field-error name="nationality" />
        </div>
    </div>
</section>

<section class="ms-form-section" aria-labelledby="s-work">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="s-work"><span class="ms-form-section__n">2</span>{{ __('Work and contact') }}</h2>
        <p class="ms-small ms-muted">{{ __('Most trainees are sent by their employer. The company lets you find a whole group at once.') }}</p>
    </div>
    <div class="ms-grid-fields">
        <div class="ms-field @error('company') ms-field--error @enderror">
            <label class="ms-label" for="company">{{ __('Company') }} <span class="ms-optional">{{ __('optional') }}</span></label>
            <input class="ms-input" id="company" name="company" value="{{ old('company', $trainee->company) }}" maxlength="255" dir="auto" autocomplete="organization">
            <x-field-error name="company" />
        </div>
        <div class="ms-field @error('job_title') ms-field--error @enderror">
            <label class="ms-label" for="job_title">{{ __('Job title') }} <span class="ms-optional">{{ __('optional') }}</span></label>
            <input class="ms-input" id="job_title" name="job_title" value="{{ old('job_title', $trainee->job_title) }}" maxlength="255" dir="auto">
            <x-field-error name="job_title" />
        </div>
    </div>
    <div class="ms-grid-fields">
        <div class="ms-field @error('phone') ms-field--error @enderror">
            <label class="ms-label" for="phone">{{ __('Phone') }} <span class="ms-optional">{{ __('optional') }}</span></label>
            <input class="ms-input" type="tel" id="phone" name="phone" value="{{ old('phone', $trainee->phone) }}" maxlength="30" dir="ltr" autocomplete="off" {!! $field('phone') !!}>
            <x-field-error name="phone" />
        </div>
        <div class="ms-field @error('email') ms-field--error @enderror">
            <label class="ms-label" for="email">{{ __('Email') }} <span class="ms-optional">{{ __('optional') }}</span></label>
            <input class="ms-input" type="email" id="email" name="email" value="{{ old('email', $trainee->email) }}" maxlength="255" dir="ltr" autocomplete="off" {!! $field('email') !!}>
            <x-field-error name="email" />
        </div>
    </div>
    <div class="ms-field @error('notes') ms-field--error @enderror">
        <label class="ms-label" for="notes">{{ __('Notes') }} <span class="ms-optional">{{ __('for staff only') }}</span></label>
        <textarea class="ms-textarea ms-textarea--short" id="notes" name="notes" rows="3" maxlength="5000" dir="auto" placeholder="{{ __('For example: needs the course in Arabic. Wears glasses for reading.') }}">{{ old('notes', $trainee->notes) }}</textarea>
        <x-field-error name="notes" />
    </div>
</section>
