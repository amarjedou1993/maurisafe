@props(['name', 'bag' => 'default'])
@error($name, $bag)
    <p class="ms-error" id="{{ $name }}-error"><x-icon name="alert" />{{ $message }}</p>
@enderror
