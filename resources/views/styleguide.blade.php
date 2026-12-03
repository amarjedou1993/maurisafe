@extends('layouts.base')

@section('title', 'Design system')
@section('noindex', true)

{{-- Living reference for the hand-written CSS in public/assets/css/maurisafe.css.
     Only served outside production (see routes/web.php). --}}

@section('body')
<header class="ms-header">
    <div class="ms-container ms-header__inner">
        @include('partials.brand')
        <nav class="ms-cluster">
            @include('partials.lang-switch')
            <span class="ms-badge ms-badge--accent">{{ $dir === 'rtl' ? 'RTL' : 'LTR' }}</span>
        </nav>
    </div>
</header>

<main id="main" class="ms-container ms-section ms-stack ms-stack--xl">
    <section class="ms-stack ms-stack--lg">
        <span class="ms-eyebrow">{{ __('Design system') }}</span>
        <h1 class="ms-display ms-h1">{!! __('Lead with <span class="ms-accent-text">safety</span> excellence') !!}</h1>
        <p class="ms-lead">{{ __('Empowering Mauritania with world-class safety training. Our new website is on its way.') }}</p>
    </section>

    <section class="ms-stack">
        <h2 class="ms-title">Colour</h2>
        <div class="ms-grid ms-grid--narrow">
            @foreach ([
                'bg' => ['Mist', '#F4F7F9'], 'surface' => ['Surface', '#FFFFFF'], 'surface-3' => ['Surface 3', '#EAF0F4'],
                'border' => ['Border strong', '#C9D5DE'], 'ink' => ['Logo navy', '#043650'], 'text' => ['Text', '#132D3D'],
                'muted' => ['Text subtle', '#455B6B'], 'accent' => ['Hard-hat yellow', '#FFC107'], 'accent-hover' => ['Yellow hover', '#FFCD38'],
                'accent-deep' => ['Amber text', '#8A6100'], 'success' => ['Success', '#137A3B'], 'warning' => ['Warning', '#B3530B'],
                'danger' => ['Danger', '#B42323'], 'info' => ['Info', '#0B62B8'],
            ] as $key => [$name, $hex])
                <div class="ms-swatch ms-swatch--{{ $key }}">
                    <div class="ms-swatch__chip"></div>
                    <strong>{{ $name }}</strong>
                    <span class="ms-mono ms-faint">{{ $hex }}</span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="ms-stack">
        <h2 class="ms-title">Type</h2>
        <div class="ms-card ms-stack ms-stack--lg">
            <p class="ms-display ms-h2">Display · Archivo 800, width 74%</p>
            <p class="ms-display ms-h3">Fire awareness training</p>
            <p class="ms-title">Section title · Archivo 800</p>
            <p class="ms-lead">Lead paragraph · 19px. Practical, certified safety courses for companies and individuals.</p>
            <p>Body · Archivo 16px. The quick brown fox jumps over the lazy dog. 0123456789</p>
            <p class="ms-small ms-muted">Small muted · 14px</p>
            <p lang="ar" dir="rtl" class="ms-h4">التدريب على السلامة · Noto Kufi Arabic / IBM Plex Sans Arabic</p>
        </div>
    </section>

    <section class="ms-stack">
        <h2 class="ms-title">Buttons</h2>
        <div class="ms-cluster">
            <button class="ms-btn ms-btn--primary ms-btn--lg">Register now <x-icon name="arrow-right" class="ms-flip-rtl" /></button>
            <button class="ms-btn ms-btn--primary">Primary</button>
            <button class="ms-btn ms-btn--outline">Outline</button>
            <button class="ms-btn">Default</button>
            <button class="ms-btn ms-btn--ink">Ink</button>
            <button class="ms-btn ms-btn--ghost">Ghost</button>
            <button class="ms-btn ms-btn--danger">Danger</button>
            <button class="ms-btn ms-btn--primary ms-btn--sm">Small</button>
            <button class="ms-btn ms-btn--outline ms-btn--icon" aria-label="Menu"><x-icon name="menu" /></button>
            <button class="ms-btn ms-btn--primary" disabled>Disabled</button>
        </div>
    </section>

    <section class="ms-grid ms-grid--wide">
        <div class="ms-card ms-stack">
            <h2 class="ms-title">Forms</h2>
            <div class="ms-form">
                <div class="ms-field">
                    <label class="ms-label" for="sg-name">Full name</label>
                    <input class="ms-input" id="sg-name" placeholder="e.g. Mohamed Ould Ahmed">
                    <p class="ms-hint">As it should appear on the certificate.</p>
                </div>
                <div class="ms-field ms-field--error">
                    <label class="ms-label" for="sg-email">Email</label>
                    <input class="ms-input" id="sg-email" value="not-an-email" aria-invalid="true" aria-describedby="sg-email-error">
                    <p class="ms-error" id="sg-email-error"><x-icon name="alert" />Enter a valid email address.</p>
                </div>
                <div class="ms-field">
                    <label class="ms-label" for="sg-course">Course</label>
                    <select class="ms-select" id="sg-course"><option>Basic first aid</option><option>Fire awareness</option></select>
                </div>
                <div class="ms-field">
                    <label class="ms-label" for="sg-pass">Password</label>
                    <x-password-input name="sg_pass" />
                </div>
                <div class="ms-field">
                    <label class="ms-label" for="sg-code">Code</label>
                    <input class="ms-input ms-input--code" id="sg-code" placeholder="000000" maxlength="6">
                </div>
                <div class="ms-field">
                    <label class="ms-label" for="sg-msg">Message</label>
                    <textarea class="ms-textarea" id="sg-msg"></textarea>
                </div>
                <label class="ms-check"><input type="checkbox" checked> I agree to be contacted</label>
            </div>
        </div>

        <div class="ms-stack">
            <div class="ms-card ms-stack">
                <h2 class="ms-title">Alerts</h2>
                <div class="ms-alert"><x-icon name="info" /><div>Your registration request has been received.</div></div>
                <div class="ms-alert ms-alert--success"><x-icon name="check-circle" /><div>Result saved. The trainee passed.</div></div>
                <div class="ms-alert ms-alert--warning"><x-icon name="alert" /><div>Only 2 recovery codes left.</div></div>
                <div class="ms-alert ms-alert--danger"><x-icon name="x-circle" /><div>The file is too large (max 20 MB).</div></div>
            </div>
            <div class="ms-card ms-stack">
                <h2 class="ms-title">Badges</h2>
                <div class="ms-cluster">
                    <span class="ms-badge">Draft</span>
                    <span class="ms-badge ms-badge--accent">Featured</span>
                    <span class="ms-badge ms-badge--success ms-badge--dot">Pass</span>
                    <span class="ms-badge ms-badge--danger ms-badge--dot">Fail</span>
                    <span class="ms-badge ms-badge--warning ms-badge--dot">Pending</span>
                    <span class="ms-badge ms-badge--info">New</span>
                </div>
            </div>
            <div class="ms-grid">
                <div class="ms-stat"><span class="ms-stat__icon"><x-icon name="users" /></span><span class="ms-stat__value">1,284</span><span class="ms-stat__label">Trainees</span></div>
                <div class="ms-card ms-card--accent ms-stack ms-stack--sm"><x-icon name="hard-hat" /><strong>Accent card</strong><span class="ms-muted ms-small">For one key call to action.</span></div>
            </div>
        </div>
    </section>

    <section class="ms-stack">
        <h2 class="ms-title">Table</h2>
        <div class="ms-card ms-card--flush">
            <div class="ms-table-wrap">
                <table class="ms-table">
                    <thead><tr><th>Trainee</th><th>Course</th><th>Exam date</th><th>Result</th><th>Score</th></tr></thead>
                    <tbody>
                        <tr><td>[Trainee name]</td><td>Basic first aid</td><td class="ms-table__nowrap">2027-01-14</td><td><span class="ms-badge ms-badge--success ms-badge--dot">Pass</span></td><td>18 / 20</td></tr>
                        <tr><td>[Trainee name]</td><td>Fire awareness</td><td class="ms-table__nowrap">2027-01-15</td><td><span class="ms-badge ms-badge--warning ms-badge--dot">Pending</span></td><td>—</td></tr>
                        <tr><td>[Trainee name]</td><td>Fire awareness</td><td class="ms-table__nowrap">2027-01-15</td><td><span class="ms-badge ms-badge--danger ms-badge--dot">Fail</span></td><td>9 / 20</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="ms-stack">
        <h2 class="ms-title">Public site</h2>
        <p class="ms-muted ms-small">Pieces for the phase 2 pages, from the approved mockups.</p>
    </section>
</main>

<section class="ms-hero ms-hero--photo">
    <div class="ms-hero__media" aria-hidden="true"></div>
    <div class="ms-hero__scrim" aria-hidden="true"></div>
    <div class="ms-container ms-section ms-stack ms-stack--lg">
        <span class="ms-eyebrow ms-rise ms-delay-1">Maurisafe Training · Nouakchott, Mauritania</span>
        <h1 class="ms-display ms-h1 ms-rise ms-delay-2">Occupational Health &amp; <span class="ms-accent-text">Safety</span> Excellence</h1>
        <p class="ms-lead ms-rise ms-delay-3">Certified HSE training and consultancy for high-risk industries across Mauritania.</p>
        <div class="ms-cluster ms-rise ms-delay-4">
            <a href="#sg-courses" class="ms-btn ms-btn--primary">View upcoming courses <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></a>
            <a href="#sg-courses" class="ms-btn ms-btn--outline-light">Request a private session</a>
        </div>
        <div class="ms-cluster ms-rise ms-delay-5" aria-hidden="true"><span class="ms-hero__progress"><i></i></span></div>
    </div>
</section>

<div class="ms-overlap">
    <div class="ms-container">
        <div class="ms-overlap__panel ms-rise ms-delay-5">
            <div class="ms-stack ms-stack--xs"><strong class="ms-h3 ms-accent-text">Highfield</strong><strong>Approved Training Center</strong><span class="ms-small ms-muted">Globally recognized qualifications</span></div>
            <div class="ms-stack ms-stack--xs"><strong class="ms-h3">IOSH &amp; NEBOSH</strong><strong>Level 6 Diploma Leadership</strong><span class="ms-small ms-muted">18+ years frontline industrial experience</span></div>
            <div class="ms-stack ms-stack--xs"><strong class="ms-h3 ms-accent-text">2 Languages</strong><strong>Arabic · English</strong><span class="ms-small ms-muted">Bilingual delivery for local and international teams</span></div>
        </div>
    </div>
</div>

<section class="ms-section" id="sg-courses">
    <div class="ms-container ms-stack ms-stack--lg">
        <div class="ms-stack" data-reveal>
            <span class="ms-eyebrow">Public courses</span>
            <h2 class="ms-display ms-h2">Upcoming Public Courses in Nouakchott</h2>
        </div>
        <div class="ms-table-card" data-reveal>
            <table class="ms-table ms-table--roomy">
                <thead><tr><th>Course title</th><th>Accreditation</th><th>Next date</th><th>Language</th><th>Duration</th><th class="ms-visually-hidden">Action</th></tr></thead>
                <tbody>
                    <tr><td><strong>Basic First Aid, CPR &amp; AED</strong></td><td><span class="ms-badge ms-badge--accent">Highfield Accredited</span></td><td class="ms-table__nowrap">14 Dec 2026</td><td><span class="ms-badge">English</span></td><td>1 Day</td><td><a href="#" class="ms-btn ms-btn--primary ms-btn--sm">Reserve Seat</a></td></tr>
                    <tr><td><strong>Risk Assessment &amp; Permit-to-Work (PTW) Mastery</strong></td><td><span class="ms-badge">Maurisafe Accredited</span></td><td class="ms-table__nowrap">21–22 Dec 2026</td><td><span class="ms-badge">English</span></td><td>2 Days</td><td><a href="#" class="ms-btn ms-btn--primary ms-btn--sm">Reserve Seat</a></td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="ms-section ms-section--ink">
    <div class="ms-container ms-stats-band" data-reveal>
        <div><span class="ms-stats-band__value"><span data-count="18">18</span><span class="ms-accent-text">+</span></span><span class="ms-stats-band__label">years frontline industrial experience</span></div>
        <div><span class="ms-stats-band__value"><span data-count="5">5</span></span><span class="ms-stats-band__label">Highfield accredited qualifications</span></div>
        <div><span class="ms-stats-band__value"><span data-count="2">2</span></span><span class="ms-stats-band__label">training languages</span></div>
        <div><span class="ms-stats-band__value"><span data-count="4">4</span></span><span class="ms-stats-band__label">high-risk sectors served</span></div>
    </div>
</section>

<section class="ms-section ms-section--alt">
    <div class="ms-container ms-stack ms-stack--lg">
        <div class="ms-stack" data-reveal>
            <span class="ms-eyebrow">Training programs</span>
            <h2 class="ms-display ms-h2">Hover the cards and tiles</h2>
        </div>
        <div class="ms-grid">
            @foreach (['Working at Height & Fall Protection', 'Confined Space Entry & Standby Awareness', 'Basic Fire Safety & Emergency Response'] as $program)
                <a href="#" class="ms-card ms-card--flush ms-card--interactive ms-stack" data-reveal>
                    <div class="ms-zoom ms-placeholder"><div class="ms-zoom__inner ms-placeholder"></div></div>
                    <div class="ms-stack ms-stack--sm ms-card__body">
                        <span class="ms-badge ms-badge--accent">Highfield Accredited</span>
                        <strong class="ms-h4">{{ $program }}</strong>
                        <span class="ms-accent-text ms-small ms-cluster">Learn more <x-icon name="arrow-right" class="ms-card__arrow ms-flip-rtl" /></span>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="ms-grid">
            @foreach (['Mining & Quarrying', 'Oil, Gas & Energy', 'Construction & Infrastructure', 'Manufacturing, Logistics & Port Operations'] as $sector)
                <div class="ms-tile" data-reveal>
                    <div class="ms-zoom"><div class="ms-zoom__inner ms-placeholder ms-placeholder--ink"></div></div>
                    <span class="ms-tile__label">{{ $sector }}</span>
                </div>
            @endforeach
        </div>
    </div>
</section>

<div class="ms-container ms-section">
    <section class="ms-card ms-card--flush">
        <div class="ms-empty">
            <span class="ms-empty__icon"><x-icon name="inbox" /></span>
            <h3>Empty state</h3>
            <p>Used when a list has nothing in it yet. Says what will show up here.</p>
            <button class="ms-btn ms-btn--primary ms-btn--sm">Add the first one</button>
        </div>
    </section>
</div>
<div class="ms-hazard-bar" aria-hidden="true"></div>
@endsection
