{{-- "Leave without saving?" Shown by maurisafe.js when someone leaves a page whose
     <form data-dirty-guard> has changes that are not saved yet (a link, a menu item,
     a keyboard shortcut or another form on the page). Saving the form itself never asks. --}}
<dialog class="ms-dialog ms-dialog--leave" id="leave-dialog" aria-labelledby="leave-dialog-title" aria-describedby="leave-dialog-text" data-leave-dialog>
    <div class="ms-dialog__body">
        <span class="ms-dialog__icon ms-dialog__icon--warning"><x-icon name="alert" /></span>
        <div class="ms-stack ms-stack--sm">
            <h2 class="ms-dialog__title" id="leave-dialog-title">{{ __('Leave without saving?') }}</h2>
            <p class="ms-muted ms-small" id="leave-dialog-text">{{ __('You have changes on this page that are not saved yet. If you leave now, they will be lost.') }}</p>
        </div>
        <div class="ms-dialog__actions">
            <button type="button" class="ms-btn ms-btn--danger" data-leave-go>{{ __('Leave without saving') }}</button>
            <button type="button" class="ms-btn ms-btn--primary" data-leave-stay>{{ __('Keep editing') }}</button>
        </div>
    </div>
</dialog>
