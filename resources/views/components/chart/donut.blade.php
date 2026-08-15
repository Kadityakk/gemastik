@props([
    'segments' => [],
    'centerValue' => null,
    'centerLabel' => null,
])

@php
    /*
     * Donat digambar dengan stroke-dasharray pada lingkaran SVG: tanpa pustaka
     * chart tambahan, tetap tajam di layar retina, dan ikut menyesuaikan lebar
     * kontainer karena viewBox-nya relatif.
     */
    $segments = collect($segments)->filter(fn ($segment) => (float) $segment['value'] > 0)->values();
    $total = (float) $segments->sum('value');

    $size = 180;
    $thickness = 26;
    $radius = ($size - $thickness) / 2;
    $circumference = 2 * M_PI * $radius;
    $offset = 0.0;
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col items-center gap-5 sm:flex-row sm:items-center']) }}>
    <div class="relative w-full max-w-[180px] shrink-0">
        <svg viewBox="0 0 {{ $size }} {{ $size }}" class="h-auto w-full" role="img"
             aria-label="Distribusi status laporan">
            <g transform="rotate(-90 {{ $size / 2 }} {{ $size / 2 }})">
                <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $radius }}"
                        fill="none" stroke="#edead9" stroke-width="{{ $thickness }}" />

                @foreach ($segments as $segment)
                    @php
                        $length = $total > 0 ? (float) $segment['value'] / $total * $circumference : 0;
                    @endphp
                    <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $radius }}"
                            fill="none" stroke="{{ $segment['color'] }}" stroke-width="{{ $thickness }}"
                            stroke-dasharray="{{ round($length, 3) }} {{ round($circumference - $length, 3) }}"
                            stroke-dashoffset="{{ round(-$offset, 3) }}">
                        <title>{{ $segment['label'] }}: {{ (int) $segment['value'] }}</title>
                    </circle>
                    @php $offset += $length; @endphp
                @endforeach
            </g>
        </svg>

        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
            <span class="text-2xl font-black text-foreground">{{ $centerValue ?? (int) $total }}</span>
            @if ($centerLabel)
                <span class="text-xs font-medium text-muted-foreground">{{ $centerLabel }}</span>
            @endif
        </div>
    </div>

    <ul class="w-full space-y-2">
        @forelse ($segments as $segment)
            <li class="flex items-center gap-2.5 text-sm">
                <span class="h-3 w-3 shrink-0 rounded-sm" style="background: {{ $segment['color'] }}"></span>
                <span class="min-w-0 flex-1 truncate text-muted-foreground">{{ $segment['label'] }}</span>
                <span class="shrink-0 font-bold text-foreground">{{ (int) $segment['value'] }}</span>
                <span class="w-11 shrink-0 text-right text-xs text-muted-foreground">
                    {{ $total > 0 ? round((float) $segment['value'] / $total * 100) : 0 }}%
                </span>
            </li>
        @empty
            <li class="text-sm text-muted-foreground">Belum ada laporan pada periode ini.</li>
        @endforelse
    </ul>
</div>
