<x-mail::message>
# {{ __('Your sign-in code') }}

{{ __('Hello :name,', ['name' => $name]) }}

{{ __('Type this code on the Maurisafe sign-in page to finish signing in:') }}

<table class="login-code" role="presentation" cellpadding="0" cellspacing="0" width="100%">
<tr>
<td class="login-code__cell" dir="ltr">{{ $code }}</td>
</tr>
</table>

{{ __('The code works once and expires in :minutes minutes.', ['minutes' => $minutes]) }}

<x-mail::subcopy>
{{ __('Did not try to sign in? Someone may know your password. Change it under Account security, or ask a super admin to reset it. Never share this code: Maurisafe will never ask you for it.') }}
</x-mail::subcopy>
</x-mail::message>
