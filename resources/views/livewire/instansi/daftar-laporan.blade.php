<div class="space-y-5">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Laporan Masuk</h1>
        <p class="text-sm text-slate-600">
            Seluruh laporan yang diteruskan ke {{ auth()->user()->agency?->name }}.
        </p>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Baru Masuk" :value="$stats['baru_masuk']" />
        <x-stat-card label="Dalam Proses" :value="$stats['dalam_proses']" tone="sky" />
        <x-stat-card label="Selesai" :value="$stats['selesai']" tone="emerald" />
        <x-stat-card label="Terlambat SLA" :value="$stats['terlambat_sla']" tone="rose" />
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
               class="card flex gap-4 p-4 transition hover:border-sky-300 hover:shadow">
                <div class="hidden h-20 w-20 shrink-0 overflow-hidden rounded-lg bg-slate-100 sm:block">
                    @if ($report->beforePhotos->isNotEmpty())
                        <img src="{{ $report->beforePhotos->first()->url }}" alt="" class="h-full w-full object-cover">
                    @endif
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-semibold text-slate-900">{{ $report->title }}</p>
                        <x-status-badge :status="$report->status" />

                        @if ($report->is_high_volume)
                            <span class="rounded-full bg-rose-600 px-2 py-0.5 text-xs font-bold text-white">
                                Banyak Laporan Serupa · {{ $report->reporter_count }} warga
                            </span>
                        @endif

                        @if ($report->is_overdue)
                            <span class="rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700">
                                Lewat SLA
                            </span>
                        @endif
                    </div>

                    <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $report->description }}</p>

                    <p class="mt-2 text-xs text-slate-500">
                        {{ $report->category?->name }} &middot; {{ $report->address_text ?: 'Tanpa alamat' }} &middot;
                        {{ $report->created_at->translatedFormat('d M Y, H:i') }}
                        @if ($report->latestAssignment)
                            &middot; Petugas: {{ $report->latestAssignment->petugas?->name }}
                        @endif
                    </p>
                </div>
            </a>
        @empty
            <div class="card p-10 text-center">
                <p class="font-semibold text-slate-900">Tidak ada laporan yang cocok</p>
                <p class="mt-1 text-sm text-slate-600">Ubah filter untuk melihat laporan lain.</p>
            </div>
        @endforelse
    </div>

    {{ $reports->links() }}
</div>
