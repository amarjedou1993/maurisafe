{{-- Shown once, right after a link is made: emailed, and here in case the email does not arrive. --}}
@if ($link = session('access_link'))
    <section class="ms-callout" data-autofocus tabindex="-1" aria-labelledby="access-link-title">
        <span class="ms-callout__icon"><x-icon name="{{ $link['sent'] ? 'mail' : 'alert' }}" /></span>
        <div class="ms-stack ms-stack--sm">
            <h2 class="ms-callout__title" id="access-link-title">
                @if ($link['kind'] === 'invite')
                    {{ $link['sent'] ? __('Invitation sent to :email', ['email' => $member->email]) : __('Invitation ready, but the email could not be sent') }}
                @else
                    {{ $link['sent'] ? __('Password reset. A link to choose a new one went to :email', ['email' => $member->email]) : __('Password reset, but the email could not be sent') }}
                @endif
            </h2>
            <p class="ms-small ms-muted">{{ __('If the email does not arrive, copy this private link and send it to :name yourself, for example on WhatsApp. It works once and expires in :days days. It is shown only now.', ['name' => Str::before($member->name, ' '), 'days' => \App\Support\StaffAccess::linkDays()]) }}</p>
            <div class="ms-copy-field">
                <input class="ms-input ms-mono" id="access-link" type="text" value="{{ $link['url'] }}" readonly dir="ltr" aria-label="{{ __('Private link') }}" data-select-on-focus>
                <button type="button" class="ms-btn ms-btn--primary" data-copy="{{ $link['url'] }}" data-copied-text="{{ __('Copied') }}">
                    <x-icon name="copy" /><span data-copy-label>{{ __('Copy link') }}</span>
                </button>
            </div>
        </div>
    </section>
@endif
