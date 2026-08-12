<div class="space-y-8">
    <section class="card bg-gradient-to-br from-sky-600 to-sky-800 p-8 text-white">
        <h1 class="text-2xl font-bold sm:text-3xl">Laporkan kerusakan fasilitas, pantau sampai selesai.</h1>
        <p class="mt-3 max-w-2xl text-sm text-sky-50 sm:text-base">
            BAIKI menghubungkan laporan tentang faslitas umum
            langsung ke instansi yang berwenang dengan batas waktu penanganan, eskalasi otomatis.
        </p>

        <div class="mt-6 flex flex-wrap gap-3">
            @auth
                <a href="{{ route('laporan.buat') }}" class="btn bg-white text-sky-800 hover:bg-sky-50" wire:navigate>
                    Buat Laporan
                </a>
            @else
                <a href="{{ route('daftar') }}" class="btn bg-white text-sky-800 hover:bg-sky-50" wire:navigate>
                    Daftar &amp; Lapor
                </a>
            @endauth
            <a href="{{ route('peta') }}" class="btn border border-white/60 text-white hover:bg-white/10" wire:navigate>
                Lihat Peta Laporan
            </a>
        </div>
    </section>

    <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Total Laporan" :value="$totalReports" />
        <x-stat-card label="Selesai Ditangani" :value="$completedReports" tone="emerald" />
        <x-stat-card label="Terlambat SLA" :value="$lateReports" tone="rose" />
        <x-stat-card label="Instansi Terverifikasi" :value="$totalAgencies" tone="sky" />
    </section>

    <section class="grid gap-6 lg:grid-cols-3">
        <div class="card p-6 lg:col-span-2">
            <h2 class="text-sm font-bold text-slate-900">Laporan Terbaru</h2>

            <ul class="mt-4 divide-y divide-slate-100">
                @forelse ($latest as $report)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-slate-800">{{ $report->title }}</p>
                            <p class="text-xs text-slate-500">
                                {{ $report->category?->name }} &middot; {{ $report->agency?->name }} &middot;
                                {{ $report->created_at->diffForHumans() }}
                            </p>
                        </div>
                        <x-status-badge :status="$report->status" />
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-slate-500">Belum ada laporan masuk.</li>
                @endforelse
            </ul>
        </div>

        <div class="card p-6">
            <h2 class="text-sm font-bold text-slate-900">Bagaimana Cara Kerjanya?</h2>
            <ol class="mt-3 space-y-3 text-sm text-slate-600">
                <li><span class="font-semibold text-slate-800">1. Lapor</span> foto kerusakan, tandai titik di peta, pilih kategori.</li>
                <li><span class="font-semibold text-slate-800">2. Diteruskan otomatis</span> laporan masuk ke instansi sesuai kategori.</li>
                <li><span class="font-semibold text-slate-800">3. Dipantau SLA</span> mendekati batas waktu, petugas diingatkan lewat batas, laporan dieskalasi dan masuk daftar terlambat publik.</li>
                <li><span class="font-semibold text-slate-800">4. Ditutup dengan bukti</span> foto "sesudah" wajib diunggah, lalu Anda memberi rating.</li>
            </ol>
        </div>
    </section>
</div>
