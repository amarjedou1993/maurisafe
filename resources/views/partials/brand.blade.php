{{-- Logo. Pass 'logoHref' to link somewhere other than the home page in the current language,
     'light' => true on dark (ink) backgrounds, 'small' => true in the app sidebar.
     No width/height on the img: CSS sets the height and the SVG's own 1748:630 ratio sets the width. --}}
<a href="{{ $logoHref ?? localized_route('home') }}" class="ms-logo{{ ($small ?? false) ? ' ms-logo--sm' : '' }}">
    <img src="{{ versioned_asset(($light ?? false) ? 'assets/img/maurisafe-logo-light.svg' : 'assets/img/maurisafe-logo.svg') }}" alt="{{ config('app.name') }} · {{ __('Safety training') }}">
</a>
