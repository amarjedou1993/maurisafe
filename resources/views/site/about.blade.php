@extends('layouts.site', ['active' => 'about'])

@section('title', __('About Maurisafe Training'))
@section('description', __('Maurisafe Training is a Highfield approved HSE training center in Nouakchott, led by practitioners with 18+ years of field experience. Training in Arabic and English, on-site or online.'))

@section('content')
@include('site.partials.page-hero', [
    'crumbs' => [__('Home') => localized_route('home'), __('About') => null],
    'eyebrow' => __('Who we are'),
    'title' => __('About Maurisafe Training'),
])

<section class="ms-section">
    <div class="ms-container ms-split ms-split--top">
        <div class="ms-stack ms-stack--lg" data-reveal>
            @include('site.partials.about-copy')
            <div class="ms-cluster">
                <a href="{{ localized_route('courses.index') }}" class="ms-btn ms-btn--primary">{{ __('Browse courses') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></a>
                <a href="{{ localized_route('contact') }}" class="ms-btn ms-btn--outline">{{ __('Contact us') }}</a>
            </div>
        </div>
        <div class="ms-split__media" data-reveal>
            <x-photo name="about" class="ms-split__photo" icon="users" />
            <span class="ms-split__accent" aria-hidden="true"></span>
        </div>
    </div>
</section>

<section class="ms-section ms-section--alt">
    <div class="ms-container ms-stack ms-stack--lg">
        <div class="ms-stack" data-reveal>
            <span class="ms-eyebrow">{{ __('Why Maurisafe') }}</span>
            <h2 class="ms-display ms-h2">{{ __('Key highlights') }}</h2>
        </div>
        @include('site.partials.key-highlights')
    </div>
</section>

<section class="ms-section">
    <div class="ms-container ms-stack ms-stack--lg">
        <div class="ms-grid ms-grid--wide">
            @include('site.partials.mission-vision')
        </div>
        <div class="ms-stack" data-reveal>
            <span class="ms-eyebrow">{{ __('Core values') }}</span>
        </div>
        <ul class="ms-values ms-values--flush" data-reveal>
            @foreach ([
                [__('Integrity & Quality'), __('Strict international quality assurance and ethical standards in every assessment and certification.')],
                [__('Practical Impact'), __('Hands-on, behavior-based learning that workers can immediately apply on site.')],
                [__('Prevention First'), __('Proactive hazard identification and a non-punitive safety culture where every worker takes ownership of safety.')],
                [__('Adaptability'), __('Flexible training tailored to client schedules, site environments, and operational risks.')],
            ] as [$value, $text])
                <li><strong>{{ $value }}</strong><span>{{ $text }}</span></li>
            @endforeach
        </ul>
    </div>
</section>

@include('site.partials.cta-band')
@endsection
