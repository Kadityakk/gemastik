<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-foreground">Perlu Ditindaklanjuti</h1>
            <p class="text-sm text-muted-foreground">
                Laporan {{ auth()->user()->agency?->name }} yang belum tuntas, batas SLA terdekat di atas.
            </p>
        </div>

        <a href="{{ route('instansi.laporan') }}" class="btn-secondary" wire:navigate>
            Semua Laporan Masuk
        </a>
    </div>

    <div class="space-y-3">
        @forelse ($reports as $report)
            <a href="{{ route('instansi.laporan.detail', $report) }}" wire:navigate
               class="card-interactive group flex flex-col gap-4 overflow-hidden p-4 sm:flex-row">
                <div class="h-36 w-full shrink-0 overflow-hidden rounded-lg bg-muted sm:h-20 sm:w-24">
                    @if ($report->beforePhotos->isNotEmpty())
                        <img src="{{ $report->beforePhotos->first()->url }}" alt="Foto kerusakan: {{ $report->title }}"
                             loading="lazy"
                             class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                    @endif
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-semibold text-foreground">{{ $report->title }}</p>
                        <x-status-badge :status="$report->status" />

                        @if ($report->is_high_volume)
                            <span class="rounded-full bg-destructive px-2 py-0.5 text-xs font-bold text-primary-foreground">
                                Banyak Laporan Serupa &middot; {{ $report->reporter_count }} warga
                            </span>
                        @endif

                        @if ($report->is_overdue)
                            <span class="rounded-full bg-destructive-soft px-2 py-0.5 text-xs font-semibold text-destructive">
                                Lewat SLA
                            </span>
                        @endif
                    </div>

                    <p class="mt-1 line-clamp-2 text-sm text-muted-foreground">{{ $report->description }}</p>

                    <p class="mt-2 text-xs text-muted-foreground">
                        {{ $report->category?->name }} &middot; {{ $report->address_text ?: 'Tanpa alamat' }} &middot;
                        {{ $report->created_at->translatedFormat('d M Y, H:i') }}
                        @if ($report->sla_deadline)
                            &middot; Batas SLA {{ $report->sla_deadline->translatedFormat('d M Y') }}
                        @endif
                        @if ($report->latestAssignment)
                            &middot; Petugas: {{ $report->latestAssignment->petugas?->name }}
                        @else
                            &middot; Belum ada petugas
                        @endif
                    </p>
                </div>
            </a>
        @empty
            <div class="card p-10 text-center">
                <p class="font-semibold text-foreground">Tidak ada laporan yang perlu ditindaklanjuti</p>
                <p class="mt-1 text-sm text-muted-foreground">
                    Semua laporan instansi Anda sudah selesai atau ditolak.
                </p>
            </div>
        @endforelse
    </div>

    {{ $reports->links() }}
</div>
