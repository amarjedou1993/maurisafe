<a href="{{ $href ?? route('home') }}" class="ms-logo{{ ($small ?? false) ? ' ms-logo--sm' : '' }}">
    <img src="{{ versioned_asset('assets/img/maurisafe-logo.png') }}" alt="{{ config('app.name') }} · {{ __('Safety training') }}" width="293" height="73">
</a>
