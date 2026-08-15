<div class="space-y-5">
    <div>
        <h1 class="text-xl font-bold text-foreground">Laporan Masuk</h1>
        <p class="text-sm text-muted-foreground">
            Seluruh laporan yang diteruskan ke {{ auth()->user()->agency?->name }}.
        </p>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Baru Masuk" :value="$stats['baru_masuk']" />
        <x-stat-card label="Dalam Proses" :value="$stats['dalam_proses']" tone="secondary" />
        <x-stat-card label="Selesai" :value="$stats['selesai']" tone="success" />
        <x-stat-card label="Terlambat SLA" :value="$stats['terlambat_sla']" tone="destructive" />
    </div>

    <div class="card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label class="label" for="filter-status">Status</label>
            <select id="filter-status" class="input" wire:model.live="status">
                <option value="">Semua status</option>
                @foreach ($statuses as $case)
                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="label" for="filter-category">Kategori</label>
            <select id="filter-category" class="input" wire:model.live="category_id">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="label" for="filter-area">Wilayah/Alamat</label>
            <input id="filter-area" type="text" class="input" wire:model.live.debounce.400ms="area"
                   placeholder="mis. Jl. Ahmad Yani">
        </div>

        <div>
            <label class="label" for="filter-sort">Urutkan</label>
            <select id="filter-sort" class="input" wire:model.live="sort">
                <option value="terbaru">Terbaru</option>
                <option value="terlama">Terlama</option>
                <option value="terbanyak_pelapor">Pelapor terbanyak</option>
                <option value="sla_terdekat">Batas SLA terdekat</option>
            </select>
        </div>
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
                                Banyak Laporan Serupa · {{ $report->reporter_count }} warga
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
                        {{ $report->category?->name }} &middot;
                        @if ($report->regency) {{ $report->regency->shortLabel() }} &middot; @endif
                        {{ $report->address_text ?: 'Tanpa alamat' }} &middot;
                        {{ $report->created_at->translatedFormat('d M Y, H:i') }}
                        @if ($report->latestAssignment)
                            &middot; Petugas: {{ $report->latestAssignment->petugas?->name }}
                        @endif
                    </p>
                </div>
            </a>
        @empty
            <div class="card p-10 text-center">
                <p class="font-semibold text-foreground">Tidak ada laporan yang cocok</p>
                <p class="mt-1 text-sm text-muted-foreground">Ubah filter untuk melihat laporan lain.</p>
            </div>
        @endforelse
    </div>

    {{ $reports->links() }}
</div>
