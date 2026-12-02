@extends('layouts.app')

@section('title', __('Reviewer portal'))

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--sm">
            <span class="ms-eyebrow">{{ __('Reviewer portal') }}</span>
            <h1 class="ms-page__title">{{ __('Hello, :name', ['name' => Str::before(auth()->user()->name, ' ')]) }}</h1>
        </div>
    </header>

    <section class="ms-card">
        <div class="ms-empty">
            <span class="ms-empty__icon"><x-icon name="clipboard" /></span>
            <h3>{{ __('Nothing to review yet') }}</h3>
            <p>{{ trans_choice('{0} No courses are assigned to you yet.|{1} You are assigned to 1 course or session.|[2,*] You are assigned to :count courses or sessions.', $assignments) }}
               {{ __('Passed trainees and their exam papers will appear here.') }}</p>
        </div>
    </section>
@endsection
