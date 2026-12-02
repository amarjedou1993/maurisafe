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
                'bg' => ['Ground', '#0B1117'], 'surface' => ['Surface', '#121B23'], 'surface-2' => ['Surface 2', '#16212B'],
                'surface-3' => ['Surface 3', '#1E2933'], 'border' => ['Border', '#2E3B47'], 'text' => ['Text', '#F2F4F6'],
                'muted' => ['Text subtle', '#AEB8C2'], 'accent' => ['Safety orange', '#FF6B1A'], 'accent-hover' => ['Orange hover', '#FF8A47'],
                'accent-deep' => ['Orange deep', '#B4460A'], 'success' => ['Success', '#3DD68C'], 'warning' => ['Warning', '#FFC53D'],
                'danger' => ['Danger', '#FF6369'], 'info' => ['Info', '#5EB1FF'],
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
            <p class="ms-display ms-h2">Display · Archivo 900</p>
            <p class="ms-display ms-h3">Fire awareness training</p>
            <p class="ms-title">Section title · Archivo 800</p>
            <p class="ms-lead">Lead paragraph · Inter 21px. Practical, certified safety courses for companies and individuals.</p>
            <p>Body · Inter 16px. The quick brown fox jumps over the lazy dog. 0123456789</p>
            <p class="ms-small ms-muted">Small muted · 14px</p>
            <p lang="ar" dir="rtl" class="ms-h4">التدريب على السلامة · Cairo</p>
        </div>
    </section>

    <section class="ms-stack">
        <h2 class="ms-title">Buttons</h2>
        <div class="ms-cluster">
            <button class="ms-btn ms-btn--primary ms-btn--lg">Register now <x-icon name="arrow-right" class="ms-flip-rtl" /></button>
            <button class="ms-btn ms-btn--primary">Primary</button>
            <button class="ms-btn ms-btn--outline">Outline</button>
            <button class="ms-btn">Default</button>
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

    <section class="ms-card ms-card--flush">
        <div class="ms-empty">
            <span class="ms-empty__icon"><x-icon name="inbox" /></span>
            <h3>Empty state</h3>
            <p>Used when a list has nothing in it yet. Says what will show up here.</p>
            <button class="ms-btn ms-btn--primary ms-btn--sm">Add the first one</button>
        </div>
    </section>
</main>
<div class="ms-hazard-bar" aria-hidden="true"></div>
@endsection
