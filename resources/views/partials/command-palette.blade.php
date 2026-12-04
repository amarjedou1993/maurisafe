{{-- Search or jump to (Ctrl K / ⌘K, or "/"). Every entry is a real link or button,
     so the list also works with Tab and Enter; the script only filters and adds arrow keys. --}}
@php
    $go = [];
    foreach ($nav as $heading => $items) {
        foreach ($items as [$label, $routeName, $icon, $phase, $key]) {
            if ($routeName) {
                $go[] = ['label' => $label, 'href' => route($routeName), 'icon' => $icon, 'hint' => $heading ?: null, 'key' => $key];
            }
        }
    }

    $do = [];
    if (! $inReview) {
        $do[] = ['label' => __('Add a course'), 'href' => route('admin.courses.create'), 'icon' => 'plus', 'words' => 'new course create training'];
        $do[] = ['label' => __('Schedule a session'), 'href' => route('admin.sessions.create'), 'icon' => 'calendar', 'words' => 'new session date class'];
        $do[] = ['label' => __('Add a trainee'), 'href' => route('admin.trainees.create'), 'icon' => 'user-plus', 'words' => 'new trainee person student candidate'];
        $do[] = ['label' => __('Enter exam results'), 'href' => route('admin.exams.index'), 'icon' => 'award', 'words' => 'scores marks papers upload scan'];
    }
    if (! $inReview && $user->can('manage-staff')) {
        $do[] = ['label' => __('Add a staff member'), 'href' => route('admin.staff.create'), 'icon' => 'user-plus', 'words' => 'invite new user person'];
    }
    $do[] = ['label' => __('Account security'), 'href' => route('account.security'), 'icon' => 'lock', 'words' => 'password devices sign-in code 2fa'];
    if ($user->isSuperAdmin()) {
        $do[] = $inReview
            ? ['label' => __('Back office'), 'href' => route('admin.dashboard'), 'icon' => 'settings', 'words' => 'admin switch']
            : ['label' => __('Reviewer portal'), 'href' => route('review.dashboard'), 'icon' => 'clipboard', 'words' => 'review switch'];
    }
    $do[] = ['label' => __('View the public site'), 'href' => localized_route('home'), 'icon' => 'globe', 'words' => 'website home', 'external' => true];
    if ($otherLocale) {
        $do[] = ['label' => $locales[$otherLocale]['native'], 'href' => route('locale', $otherLocale), 'icon' => 'languages', 'words' => 'language arabic english عربي', 'lang' => $otherLocale];
    }
@endphp

<dialog class="ms-palette" id="palette" aria-label="{{ __('Search or jump to') }}" data-palette>
    <div class="ms-palette__search">
        <x-icon name="search" />
        <input type="text" class="ms-palette__input" placeholder="{{ __('Type a page or an action') }}" aria-label="{{ __('Type a page or an action') }}"
               autocomplete="off" spellcheck="false" role="combobox" aria-expanded="true" aria-controls="palette-list" aria-autocomplete="list" data-palette-input>
        <kbd class="ms-kbd">Esc</kbd>
    </div>

    <div class="ms-palette__list" id="palette-list" role="listbox" aria-label="{{ __('Results') }}">
        <p class="ms-palette__group" data-palette-group>{{ __('Go to') }}</p>
        @foreach ($go as $item)
            <a href="{{ $item['href'] }}" class="ms-palette__item" role="option" data-palette-item data-words="{{ Str::lower($item['label'].' '.$item['hint']) }}">
                <span class="ms-palette__icon"><x-icon :name="$item['icon']" /></span>
                <span class="ms-palette__label">{{ $item['label'] }}</span>
                @if ($item['key'])<kbd class="ms-kbd">G {{ strtoupper($item['key']) }}</kbd>@endif
            </a>
        @endforeach

        <p class="ms-palette__group" data-palette-group>{{ __('Actions') }}</p>
        @foreach ($do as $item)
            <a href="{{ $item['href'] }}" class="ms-palette__item" role="option" data-palette-item data-words="{{ Str::lower($item['label'].' '.$item['words']) }}"
               @isset($item['lang']) lang="{{ $item['lang'] }}" data-turbo="false" @endisset @if ($item['external'] ?? false) target="_blank" rel="noopener" @endif>
                <span class="ms-palette__icon"><x-icon :name="$item['icon']" /></span>
                <span class="ms-palette__label">{{ $item['label'] }}</span>
            </a>
        @endforeach
        <button type="submit" form="logout-form" class="ms-palette__item" role="option" data-palette-item data-words="{{ Str::lower(__('Sign out')) }} sign out logout">
            <span class="ms-palette__icon"><x-icon name="logout" class="ms-flip-rtl" /></span>
            <span class="ms-palette__label">{{ __('Sign out') }}</span>
        </button>

        <p class="ms-palette__empty" data-palette-empty hidden>{{ __('Nothing matches. Try another word.') }}</p>
    </div>

    <div class="ms-palette__foot" aria-hidden="true">
        <span><kbd class="ms-kbd">↑</kbd><kbd class="ms-kbd">↓</kbd> {{ __('to move') }}</span>
        <span><kbd class="ms-kbd">↵</kbd> {{ __('to open') }}</span>
        <span class="ms-palette__foot-end"><kbd class="ms-kbd">?</kbd> {{ __('all shortcuts') }}</span>
    </div>
</dialog>

<dialog class="ms-dialog ms-shortcuts" id="shortcuts" aria-labelledby="shortcuts-title" data-shortcuts>
    <div class="ms-dialog__body">
        <div class="ms-cluster ms-cluster--between">
            <h2 class="ms-dialog__title" id="shortcuts-title">{{ __('Keyboard shortcuts') }}</h2>
            <button type="button" class="ms-btn ms-btn--ghost ms-btn--icon ms-btn--sm" data-dialog-close aria-label="{{ __('Close') }}"><x-icon name="close" /></button>
        </div>
        <dl class="ms-keys">
            <div><dt>{{ __('Search or jump to') }}</dt><dd><kbd class="ms-kbd" data-mod-key>Ctrl K</kbd> <span class="ms-faint">{{ __('or') }}</span> <kbd class="ms-kbd">/</kbd></dd></div>
            @foreach ($go as $item)
                @if ($item['key'])
                    <div><dt>{{ __('Go to :page', ['page' => $item['label']]) }}</dt><dd><kbd class="ms-kbd">G</kbd> <span class="ms-faint">{{ __('then') }}</span> <kbd class="ms-kbd">{{ strtoupper($item['key']) }}</kbd></dd></div>
                @endif
            @endforeach
            <div><dt>{{ __('Show this list') }}</dt><dd><kbd class="ms-kbd">?</kbd></dd></div>
            <div><dt>{{ __('Close any window') }}</dt><dd><kbd class="ms-kbd">Esc</kbd></dd></div>
        </dl>
    </div>
</dialog>
