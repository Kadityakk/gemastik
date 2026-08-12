@props(['label', 'value', 'tone' => 'slate'])

@php
    $tones = [
        'slate' => 'text-slate-900',
        'amber' => 'text-amber-600',
        'sky' => 'text-sky-600',
        'emerald' => 'text-emerald-600',
        'rose' => 'text-rose-600',
    ];
@endphp

<div class="card p-4">
    <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">{{ $label }}</p>
    <p class="mt-1 text-2xl font-bold {{ $tones[$tone] ?? $tones['slate'] }}">{{ $value }}</p>
</div>
