<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Perlu Ditindaklanjuti</h1>
            <p class="text-sm text-slate-600">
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
                                Banyak Laporan Serupa &middot; {{ $report->reporter_count }} warga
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
                <p class="font-semibold text-slate-900">Tidak ada laporan yang perlu ditindaklanjuti</p>
                <p class="mt-1 text-sm text-slate-600">
                    Semua laporan instansi Anda sudah selesai atau ditolak.
                </p>
            </div>
        @endforelse
    </div>

    {{ $reports->links() }}
</div>
