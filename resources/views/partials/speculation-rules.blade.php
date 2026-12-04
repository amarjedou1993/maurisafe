{{--
    Instant page changes (Chrome, Edge, Opera, Samsung Internet; other browsers ignore it).
    While the pointer rests on a link (or a finger starts to press it), the browser quietly
    builds that page in the background; the click then shows it at once.
    In Search or jump to (Ctrl K) the highlighted result is made ready the same way.
    Never made ready early: pages in config('maurisafe.no_preload'), links that open a
    new tab, downloads, and any link marked data-no-preload.
    The Content-Security-Policy allows this one inline block ('inline-speculation-rules').
--}}
@php
    $speculationRules = [
        'prerender' => [
            [
                'where' => ['and' => [
                    ['href_matches' => '/*'],
                    ['not' => ['href_matches' => config('maurisafe.no_preload', [])]],
                    ['not' => ['selector_matches' => '[data-no-preload], [target="_blank"], [download], [rel~="nofollow"]']],
                ]],
                'eagerness' => 'moderate',
            ],
            [
                'where' => ['and' => [
                    ['selector_matches' => '[data-palette-item].is-active'],
                    ['href_matches' => '/*'],
                    ['not' => ['href_matches' => config('maurisafe.no_preload', [])]],
                ]],
                'eagerness' => 'immediate',
            ],
        ],
    ];
@endphp
<script type="speculationrules">{!! json_encode($speculationRules, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
