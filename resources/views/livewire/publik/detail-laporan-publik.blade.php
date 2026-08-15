<div x-data="{ lightbox: null }" class="space-y-6">

    <nav class="flex flex-wrap items-center gap-1.5 text-sm text-muted-foreground">
        <a href="{{ route('informasi') }}" class="hover:text-primary" wire:navigate>Informasi Laporan</a>
        <span aria-hidden="true">/</span>
        @if ($report->regency)
            <a href="{{ route('informasi', ['regency' => $report->regency->value]) }}" class="hover:text-primary" wire:navigate>
                {{ $report->regency->label() }}
            </a>
            <span aria-hidden="true">/</span>
        @endif
        <span class="font-medium text-foreground">{{ $report->publicReference() }}</span>
    </nav>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">

            <section class="card p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h1 class="text-xl font-bold text-foreground sm:text-2xl">{{ $report->title }}</h1>
                        <p class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted-foreground">
                            <span class="rounded bg-muted px-1.5 py-0.5 font-medium text-foreground">
                                {{ $report->category?->name }}
                            </span>
                            <span>{{ $report->created_at->translatedFormat('d F Y, H:i') }}</span>
                        </p>
                    </div>

                    <div class="flex flex-col items-start gap-1.5 sm:items-end">
                        <x-status-badge :status="$report->status" />
                        @if ($report->isOverdue())
                            <span class="inline-flex rounded-full bg-destructive px-2.5 py-0.5 text-xs font-semibold text-primary-foreground">
                                Lewat batas SLA
                            </span>
                        @endif
                    </div>
                </div>

                <p class="mt-4 text-sm leading-relaxed whitespace-pre-line text-foreground">{{ $report->description }}</p>

                <dl class="mt-5 grid gap-4 border-t border-border pt-5 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Pelapor</dt>
                        {{-- Identitas pelapor sengaja tidak pernah dirender di halaman publik. --}}
                        <dd class="mt-0.5 flex items-center gap-2 text-foreground">
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-border text-muted-foreground">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M10 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM3.465 14.493a1.23 1.23 0 0 0 .41 1.412A9.957 9.957 0 0 0 10 18c2.31 0 4.438-.784 6.131-2.1.43-.333.604-.903.408-1.41a7.002 7.002 0 0 0-13.074.003Z" />
                                </svg>
                            </span>
                            {{ $report->anonymousReporterLabel() }} (anonim)
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Jumlah Pelapor</dt>
                        <dd class="mt-0.5 text-foreground">{{ $report->reporter_count }} warga melaporkan kerusakan ini</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Daerah</dt>
                        <dd class="mt-0.5 text-foreground">{{ $report->regency?->label() ?? 'Bali' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Tingkat Kerusakan</dt>
                        <dd class="mt-0.5 text-foreground">{{ $report->damage_level ? ucfirst($report->damage_level) : 'Tidak ditentukan' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Alamat</dt>
                        <dd class="mt-0.5 text-foreground">{{ $report->address_text ?: 'Tidak dicantumkan' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="card p-5 sm:p-6">
                <h2 class="text-sm font-bold text-foreground">Progress Penanganan</h2>
                <div class="mt-4">
                    <x-progress-steps :progress="$progress" />
                </div>

                @if ($report->statusHistory->isNotEmpty())
                    <ol class="mt-6 space-y-4 border-t border-border pt-5">
                        @foreach ($report->statusHistory as $history)
                            <li class="relative flex gap-3 pl-1">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-primary ring-4 ring-ring/40"></span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-foreground">{{ $history->status->label() }}</p>
                                    <p class="text-xs text-muted-foreground">{{ $history->changed_at->translatedFormat('d M Y, H:i') }}</p>
                                    @if ($history->note)
                                        <p class="mt-1 text-xs text-muted-foreground italic">“{{ $history->note }}”</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            <section class="card p-5 sm:p-6">
                <h2 class="text-sm font-bold text-foreground">Bukti Foto</h2>
                <p class="mt-1 text-sm text-muted-foreground">Klik foto untuk memperbesar.</p>

                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    @foreach ([['Sebelum', $report->beforePhotos, 'Belum ada foto kerusakan.'], ['Sesudah', $report->afterPhotos, 'Belum ada foto hasil perbaikan.']] as [$label, $photos, $emptyText])
                        <div>
                            <p class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">{{ $label }}</p>
                            <div class="mt-2 grid grid-cols-2 gap-2">
                                @forelse ($photos as $photo)
                                    <button type="button" x-on:click="lightbox = '{{ $photo->url }}'"
                                            class="group overflow-hidden rounded-lg border border-border">
                                        <img src="{{ $photo->url }}" alt="Foto {{ mb_strtolower($label) }} perbaikan" loading="lazy"
                                             class="h-28 w-full object-cover transition duration-300 group-hover:scale-105">
                                    </button>
                                @empty
                                    <p class="col-span-2 rounded-lg bg-muted px-3 py-6 text-center text-xs text-muted-foreground">
                                        {{ $emptyText }}
                                    </p>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card p-5">
                <h2 class="text-sm font-bold text-foreground">Instansi Penanggung Jawab</h2>

                @if ($report->agency)
                    <p class="mt-3 font-semibold text-foreground">{{ $report->agency->name }}</p>
                    <p class="text-sm text-muted-foreground">{{ $report->agency->agency_type }}</p>
                    <p class="mt-1 text-sm text-muted-foreground">{{ $report->agency->coverage_area }}</p>

                    <a href="{{ route('kinerja') }}" class="btn-secondary mt-4 w-full" wire:navigate>
                        Lihat Rapor Kinerja
                    </a>
                @else
                    <p class="mt-3 text-sm text-muted-foreground">Belum ditetapkan.</p>
                @endif
            </section>

            @if ($report->latitude && $report->longitude)
                <section class="card p-5">
                    <h2 class="text-sm font-bold text-foreground">Titik Lokasi</h2>
                    <div class="mt-3" wire:ignore
                         x-data
                         x-init="createReportMap($refs.map, @js([[
                             'id' => $report->id,
                             'title' => $report->title,
                             'category' => $report->category?->name,
                             'status_label' => $report->status->label(),
                             'regency' => $report->regency?->label(),
                             'address_text' => $report->address_text,
                             'reporter_count' => $report->reporter_count,
                             'latitude' => (float) $report->latitude,
                             'longitude' => (float) $report->longitude,
                         ]]))">
                        <div x-ref="map" class="h-56 w-full rounded-lg border border-border"></div>
                    </div>
                    <p class="mt-2 text-xs text-muted-foreground">
                        {{ number_format($report->latitude, 6) }}, {{ number_format($report->longitude, 6) }}
                    </p>
                </section>
            @endif

            @if ($report->rating)
                <section class="card p-5">
                    <h2 class="text-sm font-bold text-foreground">Penilaian Pelapor</h2>
                    <div class="mt-2 flex items-center gap-1" aria-label="Rating {{ $report->rating->rating }} dari 5">
                        @foreach (range(1, 5) as $star)
                            <svg @class(['h-5 w-5', 'text-secondary' => $star <= $report->rating->rating, 'text-muted-foreground' => $star > $report->rating->rating])
                                 viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.38c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.38-1.831-4.402Z" />
                            </svg>
                        @endforeach
                    </div>
                    @if ($report->rating->feedback_text)
                        <p class="mt-2 text-sm text-muted-foreground italic">“{{ $report->rating->feedback_text }}”</p>
                    @endif
                </section>
            @endif

            @if ($related->isNotEmpty())
                <section class="card p-5">
                    <h2 class="text-sm font-bold text-foreground">Laporan Lain di Sekitar</h2>
                    <ul class="mt-3 divide-y divide-border">
                        @foreach ($related as $other)
                            <li class="py-2.5 first:pt-0 last:pb-0">
                                <a href="{{ route('informasi.detail', $other) }}" class="group block" wire:navigate>
                                    <p class="line-clamp-1 text-sm font-medium text-foreground group-hover:text-primary">
                                        {{ $other->title }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-muted-foreground">
                                        {{ $other->status->label() }} &middot; {{ $other->created_at->translatedFormat('d M Y') }}
                                    </p>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </aside>
    </div>

    {{-- Lightbox foto --}}
    <div x-show="lightbox" x-cloak x-transition
         class="fixed inset-0 z-50 flex items-center justify-center bg-foreground/80 p-4"
         x-on:click="lightbox = null" x-on:keydown.escape.window="lightbox = null" role="dialog" aria-modal="true">
        <img :src="lightbox" alt="" class="max-h-full max-w-full rounded-lg shadow-2xl">
    </div>
</div>
