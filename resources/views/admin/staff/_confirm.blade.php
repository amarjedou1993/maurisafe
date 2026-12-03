{{--
    A confirm-before-doing-it dialog.
    @include('admin.staff._confirm', ['id' => 'x', 'action' => url, 'title' => '', 'body' => '', 'button' => '', 'tone' => 'danger'|'primary'])
    Optional: 'method' => 'DELETE', 'hidden' => [name => value], 'icon'.
    Opened by <button data-dialog-open="x">.
--}}
<dialog class="ms-dialog" id="{{ $id }}" aria-labelledby="{{ $id }}-title">
    <form method="POST" action="{{ $action }}" class="ms-dialog__body" data-once>
        @csrf
        @if (($method ?? 'POST') !== 'POST') @method($method) @endif
        @foreach ($hidden ?? [] as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
        <span class="ms-dialog__icon ms-dialog__icon--{{ $tone }}"><x-icon :name="$icon ?? 'alert'" /></span>
        <div class="ms-stack ms-stack--sm">
            <h2 class="ms-dialog__title" id="{{ $id }}-title">{{ $title }}</h2>
            <p class="ms-muted ms-small">{{ $body }}</p>
        </div>
        <div class="ms-dialog__actions">
            <button type="button" class="ms-btn ms-btn--outline" data-dialog-close>{{ __('Cancel') }}</button>
            <button type="submit" class="ms-btn {{ $tone === 'danger' ? 'ms-btn--danger-solid' : 'ms-btn--primary' }}">{{ $button }}</button>
        </div>
    </form>
</dialog>
