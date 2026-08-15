@php
    use App\Enums\BaliRegency;

    // Peringkat ketepatan SLA: hanya instansi yang sudah pernah menutup laporan
    // yang punya angka bermakna, sisanya ditampilkan terpisah sebagai "belum
    // ada laporan selesai" agar tidak terlihat berkinerja 0%.
    $rated = $agencies->filter(fn ($stat) => $stat['completed_reports'] > 0);

    $slaItems = $rated->map(fn ($stat) => [
        'label' => $stat['agency']['name'],
        'sublabel' => $stat['agency']['coverage_area'].' · '.$stat['completed_reports'].' laporan selesai',
        'value' => $stat['on_time_percentage'],
        'display' => $stat['on_time_percentage'],
        'tone' => $stat['on_time_percentage'] >= 75 ? 'success' : ($stat['on_time_percentage'] >= 50 ? 'secondary' : 'destructive'),
    ])->values()->all();

    $volumeItems = $agencies
        ->sortByDesc('total_reports')
        ->take(10)
        ->map(fn ($stat) => [
            'label' => $stat['agency']['name'],
            'sublabel' => $stat['completed_reports'].' selesai · '.$stat['overdue_open_reports'].' masih terlambat',
            'value' => $stat['total_reports'],
            'display' => $stat['total_reports'],
            'tone' => 'primary',
        ])->values()->all();

    $delayItems = $agencies
        ->filter(fn ($stat) => $stat['avg_delay_days'] > 0)
        ->sortByDesc('avg_delay_days')
        ->take(10)
        ->map(fn ($stat) => [
            'label' => $stat['agency']['name'],
            'value' => $stat['avg_delay_days'],
            'display' => $stat['avg_delay_days'].' hari',
            'tone' => 'destructive',
        ])->values()->all();

    $ratingItems = $agencies
        ->filter(fn ($stat) => $stat['avg_rating'] !== null)
        ->sortByDesc('avg_rating')
        ->take(10)
        ->map(fn ($stat) => [
            'label' => $stat['agency']['name'],
            'value' => $stat['avg_rating'],
            'display' => number_format($stat['avg_rating'], 2).' / 5',
            'tone' => 'info',
        ])->values()->all();
@endphp

<div class="space-y-6">

    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-foreground">Rapor Kinerja Instansi</h1>
            <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                Terbuka untuk publik: ketepatan SLA, rata-rata keterlambatan, dan kepuasan pelapor
                seluruh instansi di Bali, ditampilkan sebagai grafik.
            </p>
        </div>

        <div class="w-full sm:w-56">
            <label class="label" for="period">Periode</label>
            <select id="period" class="input" wire:model.live="period">
                <option value="">Sepanjang waktu</option>
                @foreach ($periods as $option)
                    <option value="{{ $option }}">
                        {{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $option)->translatedFormat('F Y') }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        <button type="button" wire:click="pilihDaerah('')" class="{{ $regency === '' ? 'chip-active' : 'chip' }}">
            Seluruh Bali
        </button>
        @foreach ($regencies as $option)
            <button type="button" wire:click="pilihDaerah('{{ $option->value }}')"
                    class="{{ $regency === $option->value ? 'chip-active' : 'chip' }}">
                {{ $option->shortLabel() }}
            </button>
        @endforeach
    </div>

    {{-- Ringkasan --}}
    <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-5">
            <p class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Ketepatan SLA</p>
            <p @class([
                'mt-1 text-3xl font-black',
                'text-success' => $summary['on_time_percentage'] >= 75,
                'text-secondary-hover' => $summary['on_time_percentage'] < 75 && $summary['on_time_percentage'] >= 50,
                'text-destructive' => $summary['on_time_percentage'] < 50,
            ])>{{ $summary['on_time_percentage'] }}%</p>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-muted">
                <div @class([
                    'h-full rounded-full transition-all duration-700',
                    'bg-success' => $summary['on_time_percentage'] >= 75,
                    'bg-secondary' => $summary['on_time_percentage'] < 75 && $summary['on_time_percentage'] >= 50,
                    'bg-destructive' => $summary['on_time_percentage'] < 50,
                ]) style="width: {{ $summary['on_time_percentage'] }}%"></div>
            </div>
            <p class="mt-1 text-xs text-muted-foreground">dari {{ $summary['completed_reports'] }} laporan yang ditutup</p>
        </div>

        <div class="card p-5">
            <p class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Laporan Ditangani</p>
            <p class="mt-1 text-3xl font-black text-foreground">{{ number_format($summary['total_reports']) }}</p>
            <p class="mt-1 text-xs text-muted-foreground">oleh {{ $summary['agency_count'] }} instansi terverifikasi</p>
        </div>

        <div class="card p-5">
            <p class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Masih Terlambat</p>
            <p class="mt-1 text-3xl font-black text-destructive">{{ number_format($summary['overdue_open_reports']) }}</p>
            <p class="mt-1 text-xs text-muted-foreground">laporan lewat batas SLA dan belum ditutup</p>
        </div>

        <div class="card p-5">
            <p class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Kepuasan Pelapor</p>
            <p class="mt-1 text-3xl font-black text-info">
                {{ $summary['avg_rating'] !== null ? number_format($summary['avg_rating'], 2) : '–' }}
                <span class="text-base font-bold text-muted-foreground">/ 5</span>
            </p>
            <div class="mt-1.5 flex gap-0.5" aria-hidden="true">
                @foreach (range(1, 5) as $star)
                    <svg @class(['h-4 w-4', 'text-secondary' => $summary['avg_rating'] !== null && $star <= round($summary['avg_rating']), 'text-muted-foreground' => $summary['avg_rating'] === null || $star > round($summary['avg_rating'])])
                         viewBox="0 0 20 20" fill="currentColor">
                        <path d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.38c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.38-1.831-4.402Z" />
                    </svg>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Grafik utama --}}
    <section class="grid gap-5 lg:grid-cols-5">
        <div class="card p-5 sm:p-6 lg:col-span-3">
            <h2 class="text-base font-bold text-foreground">Ketepatan SLA per Instansi</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Persentase laporan yang ditutup sebelum batas waktu. Hijau &ge; 75%, kuning 50–74%, merah &lt; 50%.
            </p>

            <x-chart.bar-list class="mt-5" :items="$slaItems" :max="100" suffix="%"
                              empty="Belum ada laporan yang selesai pada cakupan ini." />

            @if ($agencies->count() > count($slaItems))
                <p class="mt-4 border-t border-border pt-3 text-xs text-muted-foreground">
                    {{ $agencies->count() - count($slaItems) }} instansi lain belum menutup laporan apa pun pada
                    periode ini, sehingga belum punya angka ketepatan SLA.
                </p>
            @endif
        </div>

        <div class="card p-5 sm:p-6 lg:col-span-2">
            <h2 class="text-base font-bold text-foreground">Distribusi Status Laporan</h2>
            <p class="mt-1 text-sm text-muted-foreground">Posisi seluruh laporan pada alur penanganan.</p>

            <x-chart.donut class="mt-5" :segments="$statusSegments"
                           :center-value="number_format($summary['total_reports'])" center-label="laporan" />
        </div>
    </section>

    <section class="grid gap-5 lg:grid-cols-3">
        <div class="card p-5 sm:p-6">
            <h2 class="text-base font-bold text-foreground">Volume Laporan Terbanyak</h2>
            <p class="mt-1 text-sm text-muted-foreground">Instansi dengan beban laporan tertinggi.</p>
            <x-chart.bar-list class="mt-5" :items="$volumeItems" />
        </div>

        <div class="card p-5 sm:p-6">
            <h2 class="text-base font-bold text-foreground">Rata-rata Keterlambatan</h2>
            <p class="mt-1 text-sm text-muted-foreground">Selisih hari antara penutupan laporan dan batas SLA.</p>
            <x-chart.bar-list class="mt-5" :items="$delayItems"
                              empty="Tidak ada instansi yang menutup laporan melewati batas SLA." />
        </div>

        <div class="card p-5 sm:p-6">
            <h2 class="text-base font-bold text-foreground">Kepuasan Pelapor</h2>
            <p class="mt-1 text-sm text-muted-foreground">Rata-rata rating dari warga setelah laporan ditutup.</p>
            <x-chart.bar-list class="mt-5" :items="$ratingItems" :max="5"
                              empty="Belum ada penilaian dari warga." />
        </div>
    </section>

    {{-- Daftar terlambat publik --}}
    <section class="card p-5 sm:p-6">
        <h2 class="text-base font-bold text-destructive">Daftar Terlambat Publik</h2>
        <p class="mt-1 text-sm text-muted-foreground">
            Laporan yang melewati batas SLA dan belum ditutup. Tetap ditampilkan sebagai bentuk transparansi.
        </p>

        <ul class="mt-4 divide-y divide-border">
            @forelse ($lateReports as $report)
                <li>
                    <a href="{{ route('informasi.detail', $report) }}" wire:navigate
                       class="group flex flex-wrap items-center justify-between gap-3 py-3 transition hover:bg-muted">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium text-foreground group-hover:text-primary">{{ $report->title }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ $report->agency?->name }} &middot; {{ $report->category?->name }} &middot;
                                dilaporkan oleh {{ $report->reporter_count }} warga
                            </p>
                        </div>
                        <div class="shrink-0 text-right">
                            <x-status-badge :status="$report->status" />
                            <p class="mt-1 text-xs font-semibold text-destructive">
                                Terlambat {{ (int) floor(now()->diffInDays($report->sla_deadline, absolute: true)) }} hari
                            </p>
                        </div>
                    </a>
                </li>
            @empty
                <li class="py-6 text-center text-sm text-success">
                    Tidak ada laporan yang melewati batas SLA
                    {{ $regency !== '' ? 'di '.BaliRegency::from($regency)->label() : 'di seluruh Bali' }}.
                </li>
            @endforelse
        </ul>
    </section>
</div>
