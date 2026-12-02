{{-- Mini bar chart, one bar per day, oldest first, today highlighted:
     @include('admin.partials.sparkline', ['points' => [0, 2, 1, ...], 'label' => 'Last 14 days'])
     Drawn left to right in both languages, as time runs on charts. --}}
@php
    $points = array_values($points);
    $n = max(1, count($points));
    $max = max(1, ...$points);
    $w = 98; $h = 34; $gap = 2;
    $bw = ($w - $gap * ($n - 1)) / $n;
@endphp
<svg class="ms-spark" viewBox="0 0 {{ $w }} {{ $h }}" role="img" aria-label="{{ $label }}: {{ array_sum($points) }}" dir="ltr">
    @foreach ($points as $i => $v)
        @php $bh = $v > 0 ? max(4, round($v / $max * $h, 2)) : 2; @endphp
        <rect class="ms-spark__bar @if ($v === 0) ms-spark__bar--zero @elseif ($i === $n - 1) ms-spark__bar--today @endif" x="{{ round($i * ($bw + $gap), 2) }}" y="{{ $h - $bh }}" width="{{ round($bw, 2) }}" height="{{ $bh }}" rx="1.5"><title>{{ $v }}</title></rect>
    @endforeach
</svg>
