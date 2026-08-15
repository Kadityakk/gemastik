@props([
    'items' => [],
    'max' => null,
    'suffix' => '',
    'empty' => 'Belum ada data.',
])

@php
    /*
     * Grafik batang horizontal: dipilih daripada batang vertikal karena label
     * instansi panjang dan jumlahnya mengikuti banyaknya kabupaten/kota — versi
     * horizontal tetap terbaca di layar ponsel tanpa memutar teks.
     */
    $items = collect($items);
    $max = $max ?: max(1, (float) $items->max('value'));

    $tones = [
        'primary' => 'bg-primary',
        'success' => 'bg-success',
        'secondary' => 'bg-secondary',
        'destructive' => 'bg-destructive',
        'info' => 'bg-info',
        'muted' => 'bg-muted-foreground',
    ];
@endphp

<ul {{ $attributes->merge(['class' => 'space-y-3']) }} role="list">
    @forelse ($items as $item)
        @php
            $value = (float) $item['value'];
            $percent = $max > 0 ? max(0, min(100, $value / $max * 100)) : 0;
        @endphp
        <li>
            <div class="flex items-baseline justify-between gap-3">
                <span class="min-w-0 truncate text-sm text-foreground" title="{{ $item['label'] }}">{{ $item['label'] }}</span>
                <span class="shrink-0 text-sm font-bold text-foreground">
                    {{ $item['display'] ?? $value }}{{ $suffix }}
                </span>
            </div>

            @isset($item['sublabel'])
                <p class="text-xs text-muted-foreground">{{ $item['sublabel'] }}</p>
            @endisset

            <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-muted"
                 role="img"
                 aria-label="{{ $item['label'] }}: {{ $item['display'] ?? $value }}{{ $suffix }}">
                <div class="h-full rounded-full transition-all duration-700 {{ $tones[$item['tone'] ?? 'primary'] ?? $tones['primary'] }}"
                     style="width: {{ $percent > 0 ? max($percent, 2) : 0 }}%"></div>
            </div>
        </li>
    @empty
        <li class="py-6 text-center text-sm text-muted-foreground">{{ $empty }}</li>
    @endforelse
</ul>
