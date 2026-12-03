{{-- Internal notes thread with an "add a note" form. Needs $notes and $action (URL). --}}
<section class="ms-card ms-card--flush" id="notes" aria-labelledby="notes-title">
    <div class="ms-card__head">
        <div class="ms-card__titles">
            <h2 class="ms-card__title" id="notes-title">{{ __('Notes') }} @if ($notes->count())<span class="ms-tabs__count">{{ $notes->count() }}</span>@endif</h2>
            <p class="ms-card__sub">{{ __('For the team only. Never sent to the person.') }}</p>
        </div>
    </div>
    <form method="POST" action="{{ $action }}" class="ms-note-form" data-once>
        @csrf
        <label for="note-body" class="ms-visually-hidden">{{ __('New note') }}</label>
        <textarea class="ms-textarea ms-textarea--short" id="note-body" name="body" rows="2" maxlength="3000" dir="auto" required
            placeholder="{{ __('For example: Called, will confirm by Thursday.') }}"
            @error('body') aria-invalid="true" aria-describedby="body-error" @enderror>{{ old('body') }}</textarea>
        <x-field-error name="body" />
        <div class="ms-note-form__actions">
            <button type="submit" class="ms-btn ms-btn--primary ms-btn--sm"><x-icon name="send" class="ms-flip-rtl" />{{ __('Add note') }}</button>
        </div>
    </form>
    @if ($notes->isNotEmpty())
        <ol class="ms-notes">
            @foreach ($notes as $note)
                <li class="ms-note">
                    <span class="ms-avatar ms-avatar--xs ms-avatar--{{ $note->user?->role?->value ?? 'admin' }}" aria-hidden="true">{{ $note->user?->initials() ?? '?' }}</span>
                    <div class="ms-note__main">
                        <p class="ms-note__meta"><strong>{{ $note->user?->name ?? __('Unknown') }}</strong>
                            <time datetime="{{ $note->created_at->toIso8601String() }}" title="{{ $note->created_at->format('Y-m-d H:i') }}">{{ $note->created_at->locale(app()->getLocale())->diffForHumans() }}</time></p>
                        <p class="ms-note__body" dir="auto">{{ $note->body }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</section>
