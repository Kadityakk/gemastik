<div class="space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Laporan Saya</h1>
            <p class="text-sm text-slate-600">Riwayat seluruh laporan yang pernah Anda buat beserta status terkininya.</p>
        </div>

        <div class="flex items-end gap-2">
            <div>
                <label class="label" for="status">Filter Status</label>
                <select id="status" class="input" wire:model.live="status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </select>
            </div>
            <a href="{{ route('laporan.buat') }}" class="btn-primary" wire:navigate>Buat Laporan</a>
        </div>
    </div>

    @forelse ($reports as $report)
        <a href="{{ route('laporan.detail', $report) }}" wire:navigate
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
                    @if ($report->duplicate_of_report_id)
                        <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700">
                            Pelapor tambahan
                        </span>
                    @endif
                    @if ($report->isOverdue())
                        <span class="rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700">
                            Lewat SLA
                        </span>
                    @endif
                </div>

                <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $report->description }}</p>

                <p class="mt-2 text-xs text-slate-500">
                    {{ $report->category?->name }} &middot; {{ $report->agency?->name }} &middot;
                    {{ $report->created_at->translatedFormat('d M Y, H:i') }}
                </p>
            </div>
        </a>
    @empty
        <div class="card p-10 text-center">
            <p class="font-semibold text-slate-900">Belum ada laporan</p>
            <p class="mt-1 text-sm text-slate-600">Laporan yang Anda buat akan muncul di sini beserta progressnya.</p>
            <a href="{{ route('laporan.buat') }}" class="btn-primary mt-4" wire:navigate>Buat Laporan Pertama</a>
        </div>
    @endforelse

    {{ $reports->links() }}
</div>
