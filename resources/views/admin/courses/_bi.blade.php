{{--
    One course text in English and Arabic, side by side (stacked on phones).
    @include('admin.courses._bi', ['field' => 'summary', 'label' => __('Summary'), 'type' => 'textarea', 'rows' => 3, 'max' => 500, 'hint' => '...'])
    type: input (default), textarea, or lines (a list typed one item per line).
    Needs $en and $ar (CourseTranslation).
--}}
@php
    $type ??= 'input';
    $rows ??= 4;
    $max ??= null;
    $hint ??= null;
    $required ??= false;
    $counter ??= false;
    $placeholders ??= [];
    $langs = ['en' => ['English', 'ltr', $en], 'ar' => ['العربية', 'rtl', $ar]];
@endphp
<div class="ms-bi" role="group" aria-labelledby="lbl-{{ $field }}">
    <div class="ms-bi__label">
        <span class="ms-label" id="lbl-{{ $field }}">{{ $label }}@if ($required) <span class="ms-req" aria-hidden="true">*</span>@endif</span>
        @if ($hint)<span class="ms-hint">{{ $hint }}</span>@endif
    </div>
    <div class="ms-bi__pair">
        @foreach ($langs as $code => [$native, $dir, $t])
            @php
                $name = "t[{$code}][{$field}]";
                $key = "t.{$code}.{$field}";
                $id = "t-{$code}-{$field}";
                $stored = $t->{$field};
                $value = old($key, is_array($stored) ? implode("\n", $stored) : $stored);
                $error = $errors->first($key);
            @endphp
            <div class="ms-field ms-bi__cell @if ($error) ms-field--error @endif">
                <label class="ms-bi__lang" for="{{ $id }}"><span class="ms-lang-tag ms-lang-tag--{{ $code }}" lang="{{ $code }}">{{ $code === 'en' ? 'EN' : 'ع' }}</span><span class="ms-visually-hidden">{{ $label }}, </span>{{ $native }}</label>
                @if ($type === 'input')
                    <input class="ms-input" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" lang="{{ $code }}" dir="{{ $dir }}"
                        @if ($max) maxlength="{{ $max }}" @endif @if ($required && $code === 'en') required @endif
                        @if ($counter) data-char-count="{{ $counter === true ? $max : $counter }}" @endif
                        @isset($placeholders[$code]) placeholder="{{ $placeholders[$code] }}" @endisset
                        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
                @else
                    <textarea class="ms-textarea" id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" lang="{{ $code }}" dir="{{ $dir }}"
                        @if ($max && $type !== 'lines') maxlength="{{ $max }}" @endif
                        @if ($counter) data-char-count="{{ $counter === true ? $max : $counter }}" @endif
                        @if ($type === 'lines') data-lines @endif
                        @isset($placeholders[$code]) placeholder="{{ $placeholders[$code] }}" @endisset
                        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{{ $value }}</textarea>
                @endif
                @if ($error)<p class="ms-error" id="{{ $id }}-error"><x-icon name="alert" />{{ $error }}</p>@endif
            </div>
        @endforeach
    </div>
</div>
