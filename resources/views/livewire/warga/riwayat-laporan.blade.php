<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-foreground">Laporan Saya</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Riwayat seluruh laporan yang pernah Anda buat beserta status terkininya.
            </p>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
            <div class="sm:w-52">
                <label class="label" for="status">Filter Status</label>
                <select id="status" class="input" wire:model.live="status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </select>
            </div>
            <a href="{{ route('laporan.buat') }}" class="btn-primary justify-center" wire:navigate>Buat Laporan</a>
        </div>
    </div>

    @forelse ($reports as $report)
        <a href="{{ route('laporan.detail', $report) }}" wire:navigate
           class="card-interactive group flex flex-col gap-4 overflow-hidden p-4 sm:flex-row">

            {{-- Foto "sebelum" milik warga: tampil di semua ukuran layar. --}}
            <div class="h-40 w-full shrink-0 overflow-hidden rounded-lg bg-muted sm:h-24 sm:w-32">
                @if ($report->beforePhotos->isNotEmpty())
                    <img src="{{ $report->beforePhotos->first()->url }}" alt="Foto kerusakan: {{ $report->title }}"
                         loading="lazy"
                         class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                @else
                    <div class="flex h-full w-full items-center justify-center text-muted-foreground">
                        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M18 8.25h.008v.008H18V8.25Zm2.25 10.5H3.75A1.5 1.5 0 0 1 2.25 17.25V6.75A1.5 1.5 0 0 1 3.75 5.25h16.5a1.5 1.5 0 0 1 1.5 1.5v10.5a1.5 1.5 0 0 1-1.5 1.5Z" />
                        </svg>
                    </div>
                @endif
            </div>

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="font-semibold text-foreground group-hover:text-primary">{{ $report->title }}</p>
                    <x-status-badge :status="$report->status" />
                    @if ($report->duplicate_of_report_id)
                        <span class="rounded-full bg-info-soft px-2 py-0.5 text-xs font-semibold text-info">
                            Pelapor tambahan
                        </span>
                    @endif
                    @if ($report->isOverdue())
                        <span class="rounded-full bg-destructive-soft px-2 py-0.5 text-xs font-semibold text-destructive">
                            Lewat SLA
                        </span>
                    @endif
                </div>

                <p class="mt-1 line-clamp-2 text-sm text-muted-foreground">{{ $report->description }}</p>

                <p class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground">
                    <span class="rounded bg-muted px-1.5 py-0.5 font-medium text-foreground">{{ $report->category?->name }}</span>
                    <span>{{ $report->agency?->name }}</span>
                    @if ($report->regency)
                        <span>&middot; {{ $report->regency->label() }}</span>
                    @endif
                    <span>&middot; {{ $report->created_at->translatedFormat('d M Y, H:i') }}</span>
                </p>
            </div>
        </a>
    @empty
        <div class="card p-10 text-center">
            <p class="font-semibold text-foreground">Belum ada laporan</p>
            <p class="mt-1 text-sm text-muted-foreground">Laporan yang Anda buat akan muncul di sini beserta progressnya.</p>
            <a href="{{ route('laporan.buat') }}" class="btn-primary mt-4" wire:navigate>Buat Laporan Pertama</a>
        </div>
    @endforelse

    {{ $reports->links() }}
</div>
