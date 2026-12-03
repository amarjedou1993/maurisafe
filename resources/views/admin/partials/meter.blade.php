{{-- A slim score bar (SVG, so no inline style is needed under the CSP). Needs $percent; optional $tone, $pass (pass mark %). --}}
<svg class="ms-meter ms-meter--{{ $tone ?? 'neutral' }}" viewBox="0 0 100 8" preserveAspectRatio="none" aria-hidden="true" focusable="false">
    <rect class="ms-meter__track" x="0" y="0" width="100" height="8" rx="4"/>
    <rect class="ms-meter__bar" x="0" y="0" width="{{ max(0, min(100, (int) $percent)) }}" height="8" rx="4"/>
    @isset($pass)<rect class="ms-meter__mark" x="{{ max(0, min(99, (int) $pass)) }}" y="0" width="1" height="8"/>@endisset
</svg>
