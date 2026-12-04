@foreach ($locales as $code => $locale)
    @continue($code === $currentLocale)
    <a href="{{ route('locale', $code) }}" class="ms-lang" data-turbo="false" lang="{{ $code }}" hreflang="{{ $code }}">
        <x-icon name="globe" />{{ $locale['native'] }}
    </a>
@endforeach
