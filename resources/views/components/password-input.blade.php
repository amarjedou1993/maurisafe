@props(['name', 'id' => null, 'autocomplete' => 'current-password', 'bag' => 'default'])
@php($id ??= $name)
<div class="ms-input-group">
    <input {{ $attributes->merge(['class' => 'ms-input']) }} type="password" id="{{ $id }}" name="{{ $name }}"
        autocomplete="{{ $autocomplete }}" required
        @error($name, $bag) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
    <button type="button" class="ms-input-group__btn" data-toggle-password="{{ $id }}" aria-pressed="false"
        aria-label="{{ __('Show password') }}" data-label-show="{{ __('Show password') }}" data-label-hide="{{ __('Hide password') }}">
        <x-icon name="eye" data-icon="show" />
        <x-icon name="eye-off" data-icon="hide" hidden />
    </button>
</div>
