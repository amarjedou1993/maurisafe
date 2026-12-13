<ul class="ms-values" aria-label="{{ __('Key highlights') }}" data-reveal>
    @foreach ([
        [__('Accredited Standards'), __('Internationally recognized HSE training and verifiable certification pathways.')],
        [__('Practical, Field-Led Instruction'), __('Courses shaped by real operational hazards, risk controls, and workplace realities.')],
        [__('Multilingual Delivery'), __('Programs available in Arabic, French and English to suit local and international teams.')],
        [__('Flexible Formats'), __('Delivered at our Nouakchott center, directly on-site at client facilities, or through live online sessions.')],
    ] as [$title, $text])
        <li><strong>{{ $title }}</strong><span>{{ $text }}</span></li>
    @endforeach
</ul>
