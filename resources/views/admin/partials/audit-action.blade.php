{{-- An audit action as a readable, coloured label. The raw action name stays in the title for searching. --}}
@php $tone = \App\Support\AuditAction::tone($action); @endphp
<span class="ms-action ms-tone--{{ $tone }}" title="{{ $action }}"><x-icon :name="\App\Support\AuditAction::icon($action)" />{{ \App\Support\AuditAction::label($action) }}</span>
