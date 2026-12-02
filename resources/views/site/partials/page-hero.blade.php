{{-- Ink band at the top of inner pages. $crumbs: [label => url|null], $eyebrow, $title, $lead --}}
<section class="ms-page-hero">
    <div class="ms-container ms-stack">
        @include('site.partials.breadcrumbs', ['crumbs' => $crumbs])
        @isset($eyebrow)<span class="ms-eyebrow ms-rise ms-delay-1">{{ $eyebrow }}</span>@endisset
        <h1 class="ms-display ms-h1 ms-page-hero__title ms-rise ms-delay-2">{{ $title }}</h1>
        @isset($lead)<p class="ms-lead ms-rise ms-delay-3">{{ $lead }}</p>@endisset
    </div>
</section>
