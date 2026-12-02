@extends('layouts.app')

@section('title', __('Overview'))

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <p class="ms-page__kicker">{{ __('Reviewer portal') }}</p>
            <h1 class="ms-page__title">{{ __('Hello, :name', ['name' => Str::before(auth()->user()->name, ' ')]) }}</h1>
            <p class="ms-page__lede">{{ __('Passed trainees and their exam papers will appear here for you to read and comment on.') }}</p>
        </div>
    </header>

    <section class="ms-hero-card" aria-labelledby="assigned-title">
        <div class="ms-stack ms-stack--sm">
            <h2 id="assigned-title">{{ $assignments ? __('Your assignments are ready') : __('Nothing to review yet') }}</h2>
            <p>{{ trans_choice('{0} No courses are assigned to you yet.|{1} You are assigned to 1 course or session.|[2,*] You are assigned to :count courses or sessions.', $assignments) }}
               {{ __('Maurisafe will let you know when papers are ready to review.') }}</p>
        </div>
        <p class="ms-hero-card__big">{{ $assignments }}<small>{{ __('Assignments') }}</small></p>
    </section>

    <section class="ms-stack ms-stack--sm" aria-labelledby="how-title">
        <h2 class="ms-card__title" id="how-title">{{ __('How reviewing works') }}</h2>
        <ol class="ms-how">
            <li><strong>{{ __('Maurisafe assigns you') }}</strong><p>{{ __('An admin links you to the courses or sessions you review.') }}</p></li>
            <li><strong>{{ __('You read passed papers') }}</strong><p>{{ __('Scanned exam papers open in the browser. Nothing is downloaded.') }}</p></li>
            <li><strong>{{ __('You leave comments') }}</strong><p>{{ __('Your comments are saved with a full history and reach the Maurisafe team.') }}</p></li>
        </ol>
    </section>
@endsection
