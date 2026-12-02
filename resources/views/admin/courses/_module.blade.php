{{-- One course highlight row: English and Arabic side by side. $i may be "__INDEX__" in the template. --}}
<li class="ms-repeater__row" data-repeater-row>
    <span class="ms-repeater__n" aria-hidden="true"></span>
    <div class="ms-bi__pair">
        @foreach (['en' => ['English', 'ltr'], 'ar' => ['العربية', 'rtl']] as $code => [$native, $dir])
            <div class="ms-bi__cell ms-stack ms-stack--xs">
                <span class="ms-bi__lang"><span class="ms-lang-tag ms-lang-tag--{{ $code }}" lang="{{ $code }}">{{ $code === 'en' ? 'EN' : 'ع' }}</span>{{ $native }}</span>
                <input class="ms-input" name="modules[{{ $i }}][{{ $code }}][title]" value="{{ $module[$code]['title'] ?? '' }}" maxlength="160" lang="{{ $code }}" dir="{{ $dir }}"
                    placeholder="{{ __('Highlight title') }}" aria-label="{{ __('Highlight title') }} ({{ $native }})">
                <textarea class="ms-textarea ms-textarea--short" name="modules[{{ $i }}][{{ $code }}][description]" rows="2" maxlength="600" lang="{{ $code }}" dir="{{ $dir }}"
                    placeholder="{{ __('One line of detail') }}" aria-label="{{ __('One line of detail') }} ({{ $native }})">{{ $module[$code]['description'] ?? '' }}</textarea>
            </div>
        @endforeach
    </div>
    <button type="button" class="ms-btn ms-btn--ghost ms-btn--icon ms-btn--sm ms-repeater__remove" data-repeater-remove aria-label="{{ __('Remove this highlight') }}" title="{{ __('Remove this highlight') }}" hidden><x-icon name="trash" /></button>
</li>
