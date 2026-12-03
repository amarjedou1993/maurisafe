@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
{{-- Logo PNG rendered from the official light logo SVG at its own ratio (400 × 144). --}}
<img src="{{ asset('assets/img/email-logo-light.png') }}" class="logo" width="200" height="72" alt="{{ config('app.name') }}">
</a>
</td>
</tr>
