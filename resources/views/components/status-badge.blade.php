@props(['status'])

@php
    $value = $status instanceof BackedEnum ? $status->value : (string) $status;
    $classes = match ($value) {
        'passed', 'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
        'failed' => 'border-red-200 bg-red-50 text-red-800',
        'running' => 'border-blue-200 bg-blue-50 text-blue-800',
        default => 'border-slate-200 bg-slate-50 text-slate-600',
    };
    $label = match ($value) {
        'post_update' => 'Post-update',
        default => ucfirst(str_replace('_', ' ', $value)),
    };
@endphp

<span {{ $attributes->class(['inline-flex border px-2 py-0.5 text-xs font-semibold', $classes]) }}>{{ $label }}</span>
