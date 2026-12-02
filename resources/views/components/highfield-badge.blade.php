@props(['light' => false])
{{-- Official "Highfield Approved Centre" mark (1536x397). Width/height only reserve the ratio; CSS sizes it, never stretches it. --}}
@php($file = 'assets/img/highfield-approved-centre'.($light ? '-light' : ''))
<img src="{{ asset($file.'-768.png') }}"
     srcset="{{ asset($file.'-768.png') }} 768w, {{ asset($file.'.png') }} 1536w"
     sizes="(max-width: 600px) 60vw, 320px"
     width="1536" height="397" loading="lazy" decoding="async"
     alt="{{ __('Highfield Approved Centre') }}"
     {{ $attributes->class(['ms-highfield']) }}>
