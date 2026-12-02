@foreach ($locales as $code => $locale)
    @continue($code === $currentLocale)
    <a href="{{ route('locale', $code) }}" class="ms-lang" lang="{{ $code }}" hreflang="{{ $code }}">
        <x-icon name="globe" />{{ $locale['native'] }}
    </a>
@endforeach
