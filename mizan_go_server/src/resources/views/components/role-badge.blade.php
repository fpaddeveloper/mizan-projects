@props(['role'])
@php
    $style = match ($role) {
        \App\Enums\Role::SuperAdmin => 'bg-navy text-white',
        \App\Enums\Role::Admin => 'bg-primary text-white',
        \App\Enums\Role::AdminUser => 'bg-primary-deep text-white',
        default => 'bg-primary-soft text-primary-deep',
    };
@endphp
<span class="badge {{ $style }}">{{ $role->label() }}</span>
