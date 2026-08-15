@props(['report', 'href' => null])

@php
    $href ??= route('informasi.detail', $report);
    $photo = $report->beforePhotos->first();
@endphp

<a href="{{ $href }}" wire:navigate
   {{ $attributes->merge(['class' => 'card-interactive group flex h-full flex-col overflow-hidden']) }}>

    <div class="relative aspect-[16/10] w-full overflow-hidden bg-muted">
        @if ($photo)
            <img src="{{ $photo->url }}" alt="Foto kerusakan: {{ $report->title }}" loading="lazy"
                 class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
        @else
            <div class="flex h-full w-full items-center justify-center text-muted-foreground">
                <svg class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M18 8.25h.008v.008H18V8.25Zm2.25 10.5H3.75A1.5 1.5 0 0 1 2.25 17.25V6.75A1.5 1.5 0 0 1 3.75 5.25h16.5a1.5 1.5 0 0 1 1.5 1.5v10.5a1.5 1.5 0 0 1-1.5 1.5Z" />
                </svg>
            </div>
        @endif

        <div class="absolute top-2 left-2 flex flex-wrap gap-1.5">
            <x-status-badge :status="$report->status" class="shadow-sm" />
            @if ($report->isOverdue())
                <span class="inline-flex items-center rounded-full bg-destructive px-2.5 py-0.5 text-xs font-semibold text-primary-foreground shadow-sm">
                    Lewat SLA
                </span>
            @endif
        </div>

        @if ($report->reporter_count > 1)
            <span class="absolute right-2 bottom-2 inline-flex items-center gap-1 rounded-full bg-foreground/80 px-2.5 py-0.5 text-xs font-semibold text-primary-foreground">
                {{ $report->reporter_count }} pelapor
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-4">
        <p class="line-clamp-2 font-semibold text-foreground group-hover:text-primary">{{ $report->title }}</p>

        <p class="mt-1.5 line-clamp-2 text-sm text-muted-foreground">{{ $report->description }}</p>

        <div class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground">
            <span class="rounded bg-muted px-1.5 py-0.5 font-medium text-foreground">{{ $report->category?->name }}</span>
            @if ($report->regency)
                <span>{{ $report->regency->label() }}</span>
            @endif
        </div>

        <p class="mt-auto pt-3 text-xs text-muted-foreground">
            {{ $report->publicReference() }} &middot; {{ $report->created_at->translatedFormat('d M Y') }}
        </p>
    </div>
</a>
