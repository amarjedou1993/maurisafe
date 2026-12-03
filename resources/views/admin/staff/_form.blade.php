{{-- Shared by "Add a staff member" and "Edit details". Needs $member; $protection may lock the role. --}}
@php
    $roleHelp = [
        'super_admin' => [__('Everything: courses, trainees, exam papers, staff accounts, the audit log and the reviewer portal.'), 'shield'],
        'admin' => [__('Day-to-day back office: courses, sessions, trainees, exam papers and the inbox. No staff accounts or audit log.'), 'settings'],
        'reviewer' => [__('Reviewer portal only: reads the papers of passed trainees in the courses you give them, then approves each one or raises a query.'), 'clipboard'],
    ];
    $currentRole = old('role', $member->role?->value);
    $roleLocked = isset($protection) && $protection !== null;
@endphp

<div class="ms-form-section">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title">{{ __('Who is it?') }}</h2>
        <p class="ms-small ms-muted">{{ __('Use the email address the person reads every day. Their link to choose a password goes there.') }}</p>
    </div>
    <div class="ms-stack">
        <div class="ms-field @error('name') ms-field--error @enderror">
            <label class="ms-label" for="name">{{ __('Full name') }}</label>
            <input class="ms-input" id="name" name="name" value="{{ old('name', $member->name) }}" required maxlength="255" autocomplete="off"
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            <x-field-error name="name" />
        </div>
        <div class="ms-field @error('email') ms-field--error @enderror">
            <label class="ms-label" for="email">{{ __('Email') }}</label>
            <input class="ms-input" type="email" id="email" name="email" value="{{ old('email', $member->email) }}" required maxlength="255" dir="ltr" autocomplete="off"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            <x-field-error name="email" />
        </div>
    </div>
</div>

<div class="ms-form-section">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title">{{ __('What can they do?') }}</h2>
        <p class="ms-small ms-muted">{{ __('Give each person the smallest role that lets them do their job. You can change it later.') }}</p>
    </div>
    <fieldset class="ms-fieldset ms-stack ms-stack--sm" @if ($roleLocked) aria-describedby="role-locked" @endif>
        <legend class="ms-visually-hidden">{{ __('Role') }}</legend>
        @if ($roleLocked)
            <p class="ms-alert ms-alert--warning" id="role-locked"><x-icon name="lock" /><span>{{ $protection }}</span></p>
            <input type="hidden" name="role" value="{{ $member->role->value }}">
        @endif
        <div class="ms-choices">
            @foreach (\App\Enums\StaffRole::cases() as $role)
                <label class="ms-choice">
                    <input type="radio" name="role" value="{{ $role->value }}" @checked($currentRole === $role->value) @disabled($roleLocked) required>
                    <span class="ms-choice__title ms-choice__title--icon"><x-icon :name="$roleHelp[$role->value][1]" />{{ $role->label() }}</span>
                    <span class="ms-choice__text">{{ $roleHelp[$role->value][0] }}</span>
                </label>
            @endforeach
        </div>
        <x-field-error name="role" />
    </fieldset>
</div>

@isset($courses)
    @include('admin.staff._review-courses')
@endisset

<div class="ms-form-section">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title">{{ __('Language') }}</h2>
        <p class="ms-small ms-muted">{{ __('For their emails and the screens they see after signing in.') }}</p>
    </div>
    <div class="ms-segmented" role="radiogroup" aria-label="{{ __('Language') }}">
        @foreach ($locales as $code => $locale)
            <label class="ms-segmented__item">
                <input type="radio" name="locale" value="{{ $code }}" @checked(old('locale', $member->locale ?? 'en') === $code)>
                <span>{{ $locale['native'] ?? $locale['name'] ?? strtoupper($code) }}</span>
            </label>
        @endforeach
    </div>
</div>
