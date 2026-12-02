{{-- Shared by "Add a course" and "Edit course". Needs $course, $en and $ar. --}}
@php
    $enModules = $en->modules ?? [];
    $arModules = $ar->modules ?? [];
    $modules = old('modules');
    if (! is_array($modules)) {
        $modules = [];
        for ($i = 0; $i < max(count($enModules), count($arModules)); $i++) {
            $modules[] = ['en' => $enModules[$i] ?? [], 'ar' => $arModules[$i] ?? []];
        }
    }
    $modules = array_values($modules);
    $modules[] = ['en' => [], 'ar' => []]; // one empty row, ready to fill
    $accreditation = old('accreditation', $course->accreditation?->value ?? '');
    $slug = old('slug', $course->slug);
    $isNew = ! $course->exists;
    $sections = [
        'sec-name' => __('Name'),
        'sec-glance' => __('At a glance'),
        'sec-page' => __('Course page'),
        'sec-highlights' => __('Highlights'),
        'sec-photo' => __('Photo'),
        'sec-seo' => __('Search engines'),
    ];
@endphp

<nav class="ms-form-nav" aria-label="{{ __('Sections of the form') }}">
    @foreach ($sections as $anchor => $label)
        <a href="#{{ $anchor }}" class="ms-form-nav__link">{{ $label }}</a>
    @endforeach
</nav>

@if ($errors->any())
    <div class="ms-form-section ms-form-section--alert">
        <div class="ms-alert ms-alert--danger" role="alert"><x-icon name="alert" />
            <div>{{ trans_choice('{1} One field needs attention.|[2,*] :count fields need attention.', count($errors->all())) }}</div>
        </div>
    </div>
@endif

{{-- 1. Name --}}
<section class="ms-form-section" id="sec-name" aria-labelledby="sec-name-title">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="sec-name-title"><span class="ms-form-section__n">1</span>{{ __('Name and summary') }}</h2>
        <p class="ms-small ms-muted">{{ __('Type English on one side and Arabic on the other. Arabic can come later, but a course needs both titles and summaries before it is published.') }}</p>
    </div>
    @include('admin.courses._bi', ['field' => 'title', 'label' => __('Title'), 'max' => 255, 'required' => true,
        'placeholders' => ['en' => 'Basic First Aid, CPR & AED', 'ar' => 'الإسعافات الأولية الأساسية والإنعاش القلبي الرئوي']])
    @include('admin.courses._bi', ['field' => 'summary', 'label' => __('Summary'), 'type' => 'textarea', 'rows' => 3, 'max' => 500, 'counter' => true,
        'hint' => __('One or two sentences under the title and on the course cards.')])
</section>

{{-- 2. At a glance --}}
<section class="ms-form-section" id="sec-glance" aria-labelledby="sec-glance-title">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="sec-glance-title"><span class="ms-form-section__n">2</span>{{ __('Course at a glance') }}</h2>
        <p class="ms-small ms-muted">{{ __('The facts band under the course title on the public page.') }}</p>
    </div>

    <div class="ms-grid-fields">
        <div class="ms-field @error('category') ms-field--error @enderror">
            <label class="ms-label" for="category">{{ __('Subject') }}</label>
            <select class="ms-select" id="category" name="category">
                <option value="">{{ __('Other') }}</option>
                @foreach (\App\Models\Course::categoryOptions() as $value => $label)
                    <option value="{{ $value }}" @selected(old('category', $course->category) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <span class="ms-hint">{{ __('Picks the icon used until a photo is added.') }}</span>
            <x-field-error name="category" />
        </div>
        <div class="ms-field @error('duration_days') ms-field--error @enderror">
            <label class="ms-label" for="duration_days">{{ __('Length in days') }}</label>
            <input class="ms-input" type="number" id="duration_days" name="duration_days" value="{{ old('duration_days', $course->duration_days !== null ? rtrim(rtrim(number_format((float) $course->duration_days, 1, '.', ''), '0'), '.') : '') }}" min="0.5" max="60" step="0.5" inputmode="decimal" dir="ltr">
            <x-field-error name="duration_days" />
        </div>
        <div class="ms-field @error('duration_hours') ms-field--error @enderror">
            <label class="ms-label" for="duration_hours">{{ __('Hours of training') }} <span class="ms-optional">{{ __('optional') }}</span></label>
            <input class="ms-input" type="number" id="duration_hours" name="duration_hours" value="{{ old('duration_hours', $course->duration_hours) }}" min="1" max="500" step="1" inputmode="numeric" dir="ltr">
            <x-field-error name="duration_hours" />
        </div>
    </div>

    <fieldset class="ms-fieldset ms-stack ms-stack--sm">
        <legend class="ms-label">{{ __('Certificate awarded by') }}</legend>
        <div class="ms-segmented ms-segmented--wrap">
            <label class="ms-segmented__item"><input type="radio" name="accreditation" value="highfield" @checked($accreditation === 'highfield')><span>{{ __('Highfield (UK)') }}</span></label>
            <label class="ms-segmented__item"><input type="radio" name="accreditation" value="maurisafe" @checked($accreditation === 'maurisafe')><span>{{ __('Maurisafe') }}</span></label>
            <label class="ms-segmented__item"><input type="radio" name="accreditation" value="" @checked($accreditation === '')><span>{{ __('Not shown') }}</span></label>
        </div>
        <span class="ms-hint">{{ __('Highfield courses show the Highfield Approved Centre badge on their page.') }}</span>
    </fieldset>

    @include('admin.courses._bi', ['field' => 'awarding_body', 'label' => __('Awarding body'), 'max' => 255,
        'placeholders' => ['en' => 'Highfield Qualifications (UK)', 'ar' => 'هايفيلد للمؤهلات (المملكة المتحدة)']])
    @include('admin.courses._bi', ['field' => 'duration_text', 'label' => __('Duration, as written'), 'max' => 255,
        'hint' => __('Leave empty to show the length in days, for example “1 day”.'),
        'placeholders' => ['en' => '1 day (6 hours)', 'ar' => 'يوم واحد (6 ساعات)']])
    @include('admin.courses._bi', ['field' => 'assessment', 'label' => __('Assessment'), 'max' => 255,
        'placeholders' => ['en' => '30-minute multiple-choice exam', 'ar' => 'اختبار متعدد الخيارات لمدة 30 دقيقة']])
    @include('admin.courses._bi', ['field' => 'delivery_options', 'label' => __('Delivery options'), 'max' => 255,
        'placeholders' => ['en' => 'Nouakchott training centre or on-site', 'ar' => 'مركز التدريب في نواكشوط أو في موقعكم']])
    @include('admin.courses._bi', ['field' => 'certification', 'label' => __('Certificate'), 'max' => 255,
        'hint' => __('Shown when the awarding body is empty.')])
    @include('admin.courses._bi', ['field' => 'cta_label', 'label' => __('Button text'), 'max' => 80, 'counter' => true,
        'hint' => __('The course’s own call to action. Empty shows “Request a private session”.'),
        'placeholders' => ['en' => 'Request Group Booking / Course Dates', 'ar' => 'اطلب حجزًا جماعيًا / مواعيد الدورة']])
</section>

{{-- 3. Course page --}}
<section class="ms-form-section" id="sec-page" aria-labelledby="sec-page-title">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="sec-page-title"><span class="ms-form-section__n">3</span>{{ __('Course page') }}</h2>
        <p class="ms-small ms-muted">{{ __('Leave a part empty and it is simply not shown.') }}</p>
    </div>
    @include('admin.courses._bi', ['field' => 'overview', 'label' => __('About the course'), 'type' => 'textarea', 'rows' => 8, 'max' => 10000,
        'hint' => __('Leave an empty line between paragraphs.')])
    @include('admin.courses._bi', ['field' => 'target_audience', 'label' => __('Who should attend'), 'type' => 'textarea', 'rows' => 3, 'max' => 3000])
    @include('admin.courses._bi', ['field' => 'objectives', 'label' => __('What you will learn'), 'type' => 'lines', 'rows' => 7,
        'hint' => __('One point per line. Each line becomes a tick on the page.')])
    @include('admin.courses._bi', ['field' => 'practical_skills', 'label' => __('Practical skills covered'), 'type' => 'lines', 'rows' => 5,
        'hint' => __('One skill per line.')])
</section>

{{-- 4. Highlights --}}
<section class="ms-form-section" id="sec-highlights" aria-labelledby="sec-highlights-title">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="sec-highlights-title"><span class="ms-form-section__n">4</span>{{ __('Course highlights') }}</h2>
        <p class="ms-small ms-muted">{{ __('The numbered cards on the page. Each has a short title and one line of detail. Empty rows are ignored.') }}</p>
    </div>
    <ol class="ms-repeater" data-repeater>
        @foreach ($modules as $i => $module)
            @include('admin.courses._module', ['i' => $i, 'module' => $module])
        @endforeach
    </ol>
    <template data-repeater-template>
        @include('admin.courses._module', ['i' => '__INDEX__', 'module' => ['en' => [], 'ar' => []]])
    </template>
    <button type="button" class="ms-btn ms-btn--outline ms-btn--sm ms-repeater__add" data-repeater-add hidden><x-icon name="plus" />{{ __('Add a highlight') }}</button>
</section>

{{-- 5. Photo --}}
<section class="ms-form-section" id="sec-photo" aria-labelledby="sec-photo-title">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="sec-photo-title"><span class="ms-form-section__n">5</span>{{ __('Photo') }}</h2>
        <p class="ms-small ms-muted">{{ __('A wide photo of the training in action works best. It keeps its own shape: nothing is stretched, and large photos are made lighter for fast pages.') }}</p>
    </div>
    @php $current = $course->image_path ? $course->imageUrl() : null; @endphp
    <div class="ms-photo-field @error('image') ms-field--error @enderror" data-photo-field>
        <div class="ms-photo-field__preview">
            <figure class="ms-photo-frame" data-photo-frame>
                <img src="{{ $current ?? '' }}" alt="" data-photo-preview @unless ($current) hidden @endunless
                    @if ($course->image_width) width="{{ $course->image_width }}" height="{{ $course->image_height }}" @endif>
                <span class="ms-photo-frame__empty" data-photo-empty @if ($current) hidden @endif>
                    <x-icon :name="$course->exists ? $course->icon() : 'image'" />
                    <span>{{ __('No photo yet. The page shows branded artwork instead.') }}</span>
                </span>
            </figure>
            <p class="ms-small ms-faint" data-photo-size>
                @if ($current && $course->image_width)
                    <span dir="ltr">{{ $course->image_width }} × {{ $course->image_height }} px</span>
                @endif
            </p>
        </div>
        <div class="ms-stack ms-stack--sm">
            <label class="ms-drop" for="image">
                <x-icon name="upload" />
                <span class="ms-drop__title">{{ $current ? __('Replace the photo') : __('Choose a photo') }}</span>
                <span class="ms-small ms-faint">{{ __('JPG, PNG or WebP, at least :px pixels wide, up to :mb MB.', ['px' => \App\Support\CourseImage::MIN_WIDTH, 'mb' => \App\Support\CourseImage::MAX_KB / 1024]) }}</span>
                <span class="ms-small ms-drop__file" data-photo-name></span>
            </label>
            <input class="ms-drop__input" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" data-photo-input
                @error('image') aria-invalid="true" aria-describedby="image-error" @enderror>
            <x-field-error name="image" />
            @if ($current)
                <label class="ms-check"><input type="checkbox" name="remove_image" value="1" data-photo-remove @checked(old('remove_image'))>{{ __('Remove the photo') }}</label>
            @endif
            <p class="ms-small ms-faint">{{ __('On the cards the photo is shown wide and may be trimmed at the edges; on the course page it fills the top banner.') }}</p>
        </div>
    </div>
</section>

{{-- 6. Search engines --}}
<section class="ms-form-section" id="sec-seo" aria-labelledby="sec-seo-title">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="sec-seo-title"><span class="ms-form-section__n">6</span>{{ __('Search engines') }}</h2>
        <p class="ms-small ms-muted">{{ __('How the course appears in Google. Empty fields use the title and summary.') }}</p>
    </div>

    <div class="ms-field @error('slug') ms-field--error @enderror">
        <label class="ms-label" for="slug">{{ __('Web address') }}</label>
        <div class="ms-url-input" dir="ltr">
            <span class="ms-url-input__base">{{ preg_replace('#^https?://#', '', rtrim(url('/'), '/')) }}/courses/</span>
            <input class="ms-input" id="slug" name="slug" value="{{ $slug }}" maxlength="120" pattern="[a-z0-9\-]+" spellcheck="false" autocomplete="off"
                @if ($isNew) data-slug-from="t-en-title" @endif data-slug
                @error('slug') aria-invalid="true" aria-describedby="slug-error" @enderror>
        </div>
        <span class="ms-hint">
            @if ($course->exists && $course->status === \App\Enums\CourseStatus::Published)
                <x-icon name="alert" class="ms-hint__icon" />{{ __('This course is live. Changing the address breaks links people already have.') }}
            @else
                {{ __('Lower-case letters, numbers and dashes. Made from the English title if left empty. Arabic pages use the same address under /ar.') }}
            @endif
        </span>
        <x-field-error name="slug" />
    </div>

    @include('admin.courses._bi', ['field' => 'meta_title', 'label' => __('Title in Google'), 'max' => 255, 'counter' => 60,
        'hint' => __('About 60 characters show in results.')])
    @include('admin.courses._bi', ['field' => 'meta_description', 'label' => __('Description in Google'), 'type' => 'textarea', 'rows' => 3, 'max' => 320, 'counter' => 160,
        'hint' => __('About 155 characters show in results.')])

    <div class="ms-serps">
        @foreach (['en' => [$en, 'ltr', ''], 'ar' => [$ar, 'rtl', '/ar']] as $code => [$t, $dir, $prefix])
            <div class="ms-serp" lang="{{ $code }}" dir="{{ $dir }}" data-serp="{{ $code }}" aria-hidden="true">
                <span class="ms-serp__tag">{{ $code === 'en' ? __('Google preview, English') : __('Google preview, Arabic') }}</span>
                <span class="ms-serp__url" dir="ltr">maurisafe.com{{ $prefix }} › courses › <span data-serp-slug>{{ $slug ?: '…' }}</span></span>
                <span class="ms-serp__title" data-serp-title>{{ ($t->meta_title ?: $t->title) ?: '…' }}</span>
                <span class="ms-serp__desc" data-serp-desc>{{ ($t->meta_description ?: $t->summary) ?: '…' }}</span>
            </div>
        @endforeach
    </div>
</section>

{{-- 7. Listing --}}
<section class="ms-form-section" aria-labelledby="sec-list-title">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="sec-list-title"><span class="ms-form-section__n">7</span>{{ __('Listing') }}</h2>
    </div>
    <div class="ms-grid-fields">
        <div class="ms-field @error('sort_order') ms-field--error @enderror">
            <label class="ms-label" for="sort_order">{{ __('Position in lists') }}</label>
            <input class="ms-input" type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $course->sort_order) }}" min="0" max="65000" step="1" dir="ltr">
            <span class="ms-hint">{{ __('Smaller numbers come first.') }}</span>
            <x-field-error name="sort_order" />
        </div>
        <div class="ms-field ms-field--check">
            <input type="hidden" name="is_featured" value="0">
            <label class="ms-check"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $course->is_featured))>{{ __('Feature on the home page') }}</label>
        </div>
    </div>
</section>
