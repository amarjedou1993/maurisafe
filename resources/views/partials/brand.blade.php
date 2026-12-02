{{-- Logo. Pass 'light' => true on dark (ink) backgrounds, 'small' => true in the app sidebar. --}}
<a href="{{ $href ?? localized_route('home') }}" class="ms-logo{{ ($small ?? false) ? ' ms-logo--sm' : '' }}">
    <img src="{{ versioned_asset(($light ?? false) ? 'assets/img/maurisafe-logo-light.svg' : 'assets/img/maurisafe-logo.svg') }}" alt="{{ config('app.name') }} · {{ __('Safety training') }}" width="3042" height="634">
</a>
