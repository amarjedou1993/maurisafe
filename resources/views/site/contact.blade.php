@extends('layouts.site', ['active' => 'contact'])

@section('title', __('Contact us'))
@section('description', __('Contact Maurisafe Training in Nouakchott about safety courses, private team sessions or HSE consultancy. Phone, WhatsApp, email or the form.'))

@php($contact = config('maurisafe.contact'))

@section('content')
@include('site.partials.page-hero', [
    'crumbs' => [__('Home') => localized_route('home'), __('Contact') => null],
    'eyebrow' => __('Get your consultation'),
    'title' => __('Contact us'),
    'lead' => __('Complete the form and our experts will reach out, usually within one working day.'),
])

<div class="ms-section ms-section--alt ms-section--tight">
    <div class="ms-container ms-with-aside">
        <div class="ms-with-aside__main">
            @if (session('sent'))
                @include('site.partials.form-sent', [
                    'title' => __('Message sent'),
                    'text' => __('Thank you for contacting Maurisafe. Our team will reply within one working day.'),
                ])
            @else
                <form method="POST" action="{{ localized_route('contact.store') }}" class="ms-form" data-once novalidate>
                    @csrf
                    @if ($errors->any())
                        <div class="ms-alert ms-alert--danger" role="alert"><x-icon name="alert" /><div>{{ __('Please check the highlighted fields.') }}</div></div>
                    @endif
                    <div class="ms-card ms-form-card ms-form-card--accent">
                        <div class="ms-form-grid">
                            <div class="ms-field ms-field--full @error('subject') ms-field--error @enderror">
                                <label class="ms-label" for="subject">{{ __('Subject') }}</label>
                                <select class="ms-select" id="subject" name="subject">
                                    @foreach ([
                                        'training' => __('Training courses'),
                                        'private' => __('Private or on-site training'),
                                        'consultancy' => __('HSE consultancy'),
                                        'other' => __('Something else'),
                                    ] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('subject', $subject ?? 'training') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="ms-field ms-field--full @error('name') ms-field--error @enderror">
                                <label class="ms-label" for="name">{{ __('Full name') }}</label>
                                <input class="ms-input" type="text" id="name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                                <x-field-error name="name" />
                            </div>
                            <div class="ms-field @error('phone') ms-field--error @enderror">
                                <label class="ms-label" for="phone">{{ __('Phone number') }}</label>
                                <input class="ms-input ms-ltr-input" type="tel" id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" placeholder="+222" maxlength="30" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                                <x-field-error name="phone" />
                            </div>
                            <div class="ms-field @error('email') ms-field--error @enderror">
                                <label class="ms-label" for="email">{{ __('Email address') }}</label>
                                <input class="ms-input ms-ltr-input" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="160" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                                <x-field-error name="email" />
                            </div>
                            <p class="ms-hint ms-field--full">{{ __('Give at least a phone number or an email address so we can reply.') }}</p>
                            <div class="ms-field ms-field--full @error('company') ms-field--error @enderror">
                                <label class="ms-label" for="company">{{ __('Company') }} <span class="ms-optional">{{ __('(optional)') }}</span></label>
                                <input class="ms-input" type="text" id="company" name="company" value="{{ old('company') }}" autocomplete="organization" maxlength="160">
                            </div>
                            <div class="ms-field ms-field--full @error('message') ms-field--error @enderror">
                                <label class="ms-label" for="message">{{ __('Message') }}</label>
                                <textarea class="ms-textarea" id="message" name="message" rows="5" maxlength="3000" required @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>
                                <x-field-error name="message" />
                            </div>
                            @include('site.partials.honeypot')
                        </div>
                    </div>
                    <div class="ms-cluster ms-form-submit">
                        <button type="submit" class="ms-btn ms-btn--primary ms-btn--lg">{{ __('Send message') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></button>
                    </div>
                </form>
            @endif
        </div>

        <aside class="ms-with-aside__side ms-stack">
            <div class="ms-card ms-stack ms-aside-card">
                <h2 class="ms-card__title">{{ __('Reach us directly') }}</h2>
                <ul class="ms-contact-list">
                    <li><span class="ms-stat__icon"><x-icon name="phone" /></span><div><span class="ms-small ms-muted">{{ __('Phone') }}</span><a href="tel:{{ $contact['phone_link'] }}" class="ms-ltr">{{ $contact['phone'] }}</a></div></li>
                    <li><span class="ms-stat__icon"><x-icon name="whatsapp" /></span><div><span class="ms-small ms-muted">{{ __('WhatsApp') }}</span><a href="{{ $contact['whatsapp'] }}" rel="noopener" target="_blank">{{ __('Chat with us') }}</a></div></li>
                    <li><span class="ms-stat__icon"><x-icon name="mail" /></span><div><span class="ms-small ms-muted">{{ __('Email') }}</span><a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></div></li>
                    <li><span class="ms-stat__icon"><x-icon name="map-pin" /></span><div><span class="ms-small ms-muted">{{ __('Address') }}</span><span>{{ __('Nouakchott, Mauritania') }} · {{ $contact['po_box'] }}</span></div></li>
                </ul>
            </div>
            <div class="ms-card ms-card--ink ms-stack ms-aside-card">
                <h2 class="ms-card__title">{{ __('Looking for a course date?') }}</h2>
                <p class="ms-muted ms-small">{{ __('See every upcoming public session and reserve a seat in a minute.') }}</p>
                <a href="{{ localized_route('courses.index') }}#calendar" class="ms-btn ms-btn--primary">{{ __('Upcoming courses') }}</a>
            </div>
        </aside>
    </div>
</div>
@endsection
