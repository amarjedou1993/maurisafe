{{-- Status picker card. Needs $cases (enum cases), $current (enum), $action (URL), $handler (?User), $handledAt. --}}
<section class="ms-card" aria-labelledby="status-title">
    <div class="ms-card__head"><h2 class="ms-card__title" id="status-title">{{ __('Status') }}</h2></div>
    <form method="POST" action="{{ $action }}" class="ms-stack ms-stack--sm" data-once>
        @csrf
        @method('PUT')
        <fieldset class="ms-fieldset">
            <legend class="ms-visually-hidden">{{ __('Status') }}</legend>
            <div class="ms-status-picker">
                @foreach ($cases as $case)
                    <label class="ms-status-picker__item ms-tone--{{ $case->tone() }}">
                        <input type="radio" name="status" value="{{ $case->value }}" @checked($current === $case)>
                        <span class="ms-status-picker__icon"><x-icon :name="$case->icon()" /></span>
                        <span class="ms-status-picker__text">
                            <strong>{{ $case->label() }}</strong>
                            <span>{{ $case->help() }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <button type="submit" class="ms-btn ms-btn--primary ms-btn--block"><x-icon name="check" />{{ __('Update status') }}</button>
    </form>
    @if ($handler)
        <p class="ms-card__hint">{{ __('Last handled by :name, :time.', ['name' => $handler->name, 'time' => $handledAt?->locale(app()->getLocale())->diffForHumans()]) }}</p>
    @endif
</section>
