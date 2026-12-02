@extends('layouts.site', ['active' => null])

@section('title', __('Reserve a seat'))
@section('description', __('Request a seat on a public safety course in Nouakchott, or a private session for your team at our centre or on your site. We confirm by phone or email.'))

@php
    $privateValue = \App\Enums\RequestType::PrivateSession->value;
    $publicValue = \App\Enums\RequestType::PublicSeat->value;
    $current = old('request_type', $type->value);
@endphp

@section('content')
@include('site.partials.page-hero', [
    'crumbs' => [__('Home') => localized_route('home'), __('Reserve a seat') => null],
    'eyebrow' => __('Registration'),
    'title' => __('Reserve a seat'),
    'lead' => __('Reserve seats for individual professionals or small teams. Need custom dates? Request a private session.'),
])

<div class="ms-section ms-section--alt ms-section--tight">
    <div class="ms-container ms-with-aside">
        <div class="ms-with-aside__main">
            @if (session('sent'))
                @include('site.partials.form-sent', [
                    'title' => __('Request received'),
                    'text' => __('Thank you. Our team will call or email you within one working day to confirm your seat and session details. Nothing to pay yet.'),
                ])
            @else
                <form method="POST" action="{{ localized_route('reserve.store') }}" class="ms-form ms-reserve" data-once novalidate>
                    @csrf
                    @if ($errors->any())
                        <div class="ms-alert ms-alert--danger" role="alert"><x-icon name="alert" /><div>{{ __('Please check the highlighted fields.') }}</div></div>
                    @endif

                    <div class="ms-card ms-form-card ms-form-card--accent">
                        <fieldset class="ms-fieldset ms-stack">
                            <legend class="ms-card__title">{{ __('What would you like?') }}</legend>
                            <div class="ms-choices">
                                <label class="ms-choice">
                                    <input type="radio" name="request_type" value="{{ $publicValue }}" @checked($current === $publicValue) @disabled($sessions->isEmpty())>
                                    <span class="ms-choice__title">{{ __('Public course seat') }}</span>
                                    <span class="ms-choice__text">{{ $sessions->isEmpty() ? __('No public dates are open right now.') : __('Join a scheduled session in Nouakchott') }}</span>
                                </label>
                                <label class="ms-choice">
                                    <input type="radio" name="request_type" value="{{ $privateValue }}" @checked($current === $privateValue)>
                                    <span class="ms-choice__title">{{ __('Private session') }}</span>
                                    <span class="ms-choice__text">{{ __('Your team, your dates, your site') }}</span>
                                </label>
                            </div>
                        </fieldset>

                        <div class="ms-form-grid" data-for="{{ $publicValue }}">
                            <div class="ms-field ms-field--full @error('course_session_id') ms-field--error @enderror">
                                <label class="ms-label" for="course_session_id">{{ __('Course and session') }}</label>
                                <select class="ms-select" id="course_session_id" name="course_session_id" @error('course_session_id') aria-invalid="true" aria-describedby="course_session_id-error" @enderror>
                                    <option value="">{{ __('Choose a course date') }}</option>
                                    @foreach ($sessions as $s)
                                        <option value="{{ $s->id }}" @selected((int) old('course_session_id', $selectedSession?->id) === $s->id)>{{ $s->course->title() }} · {{ $s->dateLabel() }} · {{ $s->language->label() }}</option>
                                    @endforeach
                                </select>
                                <x-field-error name="course_session_id" />
                            </div>
                            <div class="ms-field @error('seats') ms-field--error @enderror">
                                <label class="ms-label" for="seats">{{ __('Number of seats') }}</label>
                                <input class="ms-input" type="number" id="seats" name="seats" min="1" max="30" value="{{ old('seats', 1) }}" inputmode="numeric">
                                <x-field-error name="seats" />
                            </div>
                        </div>

                        <div class="ms-form-grid" data-for="{{ $privateValue }}">
                            <div class="ms-field ms-field--full @error('course_id') ms-field--error @enderror">
                                <label class="ms-label" for="course_id">{{ __('Program') }}</label>
                                <select class="ms-select" id="course_id" name="course_id">
                                    @foreach ($courses as $c)
                                        <option value="{{ $c->id }}" @selected((int) old('course_id', $selectedCourse?->id) === $c->id)>{{ $c->title() }}</option>
                                    @endforeach
                                    <option value="" @selected(old('request_type') !== null && old('course_id') === null)>{{ __('Custom / site-specific program') }}</option>
                                </select>
                                <x-field-error name="course_id" />
                            </div>
                            <div class="ms-field @error('participants') ms-field--error @enderror">
                                <label class="ms-label" for="participants">{{ __('Number of participants') }}</label>
                                <input class="ms-input" type="number" id="participants" name="participants" min="1" max="500" value="{{ old('participants', 10) }}" inputmode="numeric">
                                <x-field-error name="participants" />
                            </div>
                            <div class="ms-field @error('preferred_dates') ms-field--error @enderror">
                                <label class="ms-label" for="preferred_dates">{{ __('Preferred dates') }} <span class="ms-optional">{{ __('(optional)') }}</span></label>
                                <input class="ms-input" type="text" id="preferred_dates" name="preferred_dates" value="{{ old('preferred_dates') }}" maxlength="120" placeholder="{{ __('e.g. second half of January') }}">
                                <x-field-error name="preferred_dates" />
                            </div>
                            <div class="ms-field">
                                <label class="ms-label" for="training_language">{{ __('Training language') }}</label>
                                <select class="ms-select" id="training_language" name="training_language">
                                    @foreach (\App\Enums\TrainingLanguage::offered() as $lang)
                                        <option value="{{ $lang->value }}" @selected(old('training_language', app()->getLocale() === 'ar' ? 'ar' : 'en') === $lang->value)>{{ $lang->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="ms-field">
                                <label class="ms-label" for="location_preference">{{ __('Location') }}</label>
                                <select class="ms-select" id="location_preference" name="location_preference">
                                    <option value="our_centre" @selected(old('location_preference') === 'our_centre')>{{ __('At our centre, Nouakchott') }}</option>
                                    <option value="client_site" @selected(old('location_preference') === 'client_site')>{{ __('On your site') }}</option>
                                    <option value="online" @selected(old('location_preference') === 'online')>{{ __('Live online session') }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="ms-card ms-form-card" data-reveal>
                        <h2 class="ms-card__title">{{ __('Your details') }}</h2>
                        <div class="ms-form-grid">
                            <div class="ms-field ms-field--full @error('full_name') ms-field--error @enderror">
                                <label class="ms-label" for="full_name">{{ __('Full name') }}</label>
                                <input class="ms-input" type="text" id="full_name" name="full_name" value="{{ old('full_name') }}" autocomplete="name" maxlength="120" required @error('full_name') aria-invalid="true" aria-describedby="full_name-error" @enderror>
                                <x-field-error name="full_name" />
                            </div>
                            <div class="ms-field @error('phone') ms-field--error @enderror">
                                <label class="ms-label" for="phone">{{ __('Phone number') }}</label>
                                <input class="ms-input ms-ltr-input" type="tel" id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" placeholder="+222" maxlength="30" required @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                                <x-field-error name="phone" />
                            </div>
                            <div class="ms-field @error('email') ms-field--error @enderror">
                                <label class="ms-label" for="email">{{ __('Email address') }} <span class="ms-optional">{{ __('(optional)') }}</span></label>
                                <input class="ms-input ms-ltr-input" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="160" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                                <x-field-error name="email" />
                            </div>
                            <div class="ms-field ms-field--full @error('company') ms-field--error @enderror">
                                <label class="ms-label" for="company">{{ __('Company') }} <span class="ms-optional">{{ __('(optional)') }}</span></label>
                                <input class="ms-input" type="text" id="company" name="company" value="{{ old('company') }}" autocomplete="organization" maxlength="160">
                                <x-field-error name="company" />
                            </div>
                            <div class="ms-field ms-field--full @error('message') ms-field--error @enderror">
                                <label class="ms-label" for="message">{{ __('Message') }} <span class="ms-optional">{{ __('(optional)') }}</span></label>
                                <textarea class="ms-textarea" id="message" name="message" rows="3" maxlength="2000">{{ old('message') }}</textarea>
                                <x-field-error name="message" />
                            </div>
                            @include('site.partials.honeypot')
                        </div>
                    </div>

                    <div class="ms-cluster ms-form-submit">
                        <button type="submit" class="ms-btn ms-btn--primary ms-btn--lg">{{ __('Send request') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></button>
                        <p class="ms-small ms-muted">{{ __('This is a request, not a payment. Our team confirms your seat by phone or email.') }}</p>
                    </div>
                </form>
            @endif
        </div>

        <aside class="ms-with-aside__side ms-stack">
            @include('site.partials.next-steps')
        </aside>
    </div>
</div>
@endsection
