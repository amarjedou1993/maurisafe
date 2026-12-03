{{-- Hidden fields that keep the sort order, rows per page and any $also keys when a filter form is sent. --}}
@foreach (array_merge(['sort', 'dir', 'per_page'], $also ?? []) as $name)
    @if (filled(request()->query($name)) && ! is_array(request()->query($name)))
        <input type="hidden" name="{{ $name }}" value="{{ request()->query($name) }}">
    @endif
@endforeach
