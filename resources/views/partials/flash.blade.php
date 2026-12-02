@if (session('status'))
    <div class="ms-alert ms-alert--success" role="status">
        <x-icon name="check-circle" />
        <div>{{ session('status') }}</div>
    </div>
@endif
