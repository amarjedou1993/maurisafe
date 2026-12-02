@extends('layouts.app')

@section('title', __('Staff accounts'))

@section('crumbs')
    <li><span>{{ __('Settings') }}</span></li>
    <li><span aria-current="page">{{ __('Staff accounts') }}</span></li>
@endsection

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Staff accounts') }}</h1>
            <p class="ms-page__lede">{{ __('Who can sign in to the back office and the reviewer portal, and what each person may do.') }}</p>
        </div>
        <a href="{{ route('admin.staff.create') }}" class="ms-btn ms-btn--primary">
            <x-icon name="user-plus" />{{ __('Add a staff member') }}
        </a>
    </header>

    @php
        $tabs = [
            '' => [__('Everyone'), $counts['all']],
            'active' => [__('Active'), $counts['active']],
            'pending' => [__('Not set up yet'), $counts['pending']],
            'disabled' => [__('Disabled'), $counts['disabled']],
        ];
        $current = $filters['status'] ?? '';
    @endphp

    <div class="ms-stack">
        <nav class="ms-tabs" aria-label="{{ __('Filter by status') }}">
            @foreach ($tabs as $value => [$label, $count])
                <a class="ms-tabs__tab" href="{{ route('admin.staff.index', array_filter(['status' => $value, 'role' => $filters['role'] ?? null, 'q' => $filters['q'] ?? null])) }}"
                    @if ($current === $value) aria-current="page" @endif>
                    {{ $label }} <span class="ms-tabs__count">{{ $count }}</span>
                </a>
            @endforeach
        </nav>

        <section class="ms-card ms-card--flush">
            <form method="GET" class="ms-toolbar" role="search" data-auto-submit>
                @if ($current !== '')<input type="hidden" name="status" value="{{ $current }}">@endif
                <div class="ms-search">
                    <x-icon name="search" />
                    <input class="ms-input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search by name or email') }}" aria-label="{{ __('Search by name or email') }}">
                </div>
                <select class="ms-select ms-toolbar__select" name="role" aria-label="{{ __('Role') }}">
                    <option value="">{{ __('All roles') }}</option>
                    @foreach (\App\Enums\StaffRole::cases() as $role)
                        <option value="{{ $role->value }}" @selected(($filters['role'] ?? null) === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="ms-btn ms-btn--outline" data-auto-submit-hide>{{ __('Filter') }}</button>
            </form>

            @if ($staff->isEmpty())
                <div class="ms-empty">
                    <span class="ms-empty__icon"><x-icon name="users" /></span>
                    <h3>{{ __('Nobody matches') }}</h3>
                    <p>{{ __('Try another name, role or status.') }}</p>
                    <a href="{{ route('admin.staff.index') }}" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Show everyone') }}</a>
                </div>
            @else
                <div class="ms-table-wrap">
                    <table class="ms-table ms-table--people">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('Name') }}</th>
                                <th scope="col">{{ __('Role') }}</th>
                                <th scope="col">{{ __('Status') }}</th>
                                <th scope="col">{{ __('Two-step sign-in') }}</th>
                                <th scope="col">{{ __('Last sign-in') }}</th>
                                <th scope="col"><span class="ms-visually-hidden">{{ __('Open') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($staff as $member)
                                <tr class="ms-row-link @unless ($member->is_active) is-muted @endunless">
                                    <td>
                                        <a href="{{ route('admin.staff.show', $member) }}" class="ms-person">
                                            <span class="ms-avatar ms-avatar--{{ $member->role->value }}" aria-hidden="true">{{ $member->initials() }}</span>
                                            <span class="ms-person__meta">
                                                <span class="ms-person__name">{{ $member->name }}
                                                    @if ($member->is(auth()->user()))<span class="ms-you">{{ __('You') }}</span>@endif
                                                </span>
                                                <span class="ms-person__email" dir="ltr">{{ $member->email }}</span>
                                            </span>
                                        </a>
                                    </td>
                                    <td data-label="{{ __('Role') }}">@include('admin.staff._role')</td>
                                    <td data-label="{{ __('Status') }}">@include('admin.staff._status')</td>
                                    <td data-label="{{ __('Two-step sign-in') }}">
                                        @if ($member->hasTwoFactorEnabled())
                                            <span class="ms-yes"><x-icon name="check-circle" />{{ __('On') }}</span>
                                        @else
                                            <span class="ms-faint">{{ __('Not set up') }}</span>
                                        @endif
                                    </td>
                                    <td data-label="{{ __('Last sign-in') }}" class="ms-table__nowrap ms-muted">
                                        @if ($member->last_login_at)
                                            <time datetime="{{ $member->last_login_at->toIso8601String() }}" title="{{ $member->last_login_at->format('Y-m-d H:i') }}">{{ $member->last_login_at->diffForHumans() }}</time>
                                        @else
                                            <span class="ms-faint">{{ __('Never') }}</span>
                                        @endif
                                    </td>
                                    <td class="ms-row-link__arrow"><x-icon name="chevron-right" class="ms-flip-rtl" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
