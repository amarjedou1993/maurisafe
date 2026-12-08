{{-- Core values (client copy): eyebrow + four cards, each with a yellow dash above the title. Used on home and About. --}}
<div class="ms-stack ms-core-values">
    <span class="ms-eyebrow" data-reveal>{{ __('Core values') }}</span>
    <ul class="ms-values ms-values--flush" aria-label="{{ __('Core values') }}" data-reveal>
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
