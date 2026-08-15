@props(['label', 'value', 'tone' => 'default'])

@php
    $tones = [
        'default' => 'text-foreground',
        'primary' => 'text-primary',
        'secondary' => 'text-secondary-hover',
        'success' => 'text-success',
        'destructive' => 'text-destructive',
        'info' => 'text-info',
    ];
@endphp

<div class="card p-4">
    <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">{{ $label }}</p>
    <p class="mt-1 text-2xl font-bold {{ $tones[$tone] ?? $tones['default'] }}">{{ $value }}</p>
</div>
