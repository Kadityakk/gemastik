<div class="space-y-10 sm:space-y-14">

    {{-- Hero --}}
    <section class="animate-rise overflow-hidden rounded-2xl bg-primary px-6 py-12 text-primary-foreground sm:px-10 sm:py-16">
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-2 rounded-full bg-secondary px-3 py-1 text-xs font-semibold tracking-wide text-secondary-foreground">
                <span class="relative flex h-2 w-2">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-foreground opacity-40"></span>
                    <span class="relative inline-flex h-2 w-2 rounded-full bg-foreground"></span>
                </span>
                Melayani 9 kabupaten/kota se-Bali
            </span>

            <h1 class="mt-5 text-3xl leading-tight font-black tracking-tight sm:text-5xl">
                Laporkan kerusakan jalan di Bali.<br class="hidden sm:block">
                Pantau sampai benar-benar selesai.
            </h1>

            <p class="mt-4 max-w-2xl text-sm leading-relaxed text-primary-foreground/85 sm:text-lg">
                BAIKI meneruskan laporan Anda langsung ke instansi yang berwenang di kabupaten/kota tempat
                kerusakan berada, dengan batas waktu penanganan yang jelas dan eskalasi otomatis bila lewat.
            </p>

            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                @auth
                    <a href="{{ route('laporan.buat') }}" class="btn bg-secondary px-6 py-3 text-secondary-foreground hover:bg-secondary-hover" wire:navigate>
                        Buat Laporan
                    </a>
                @else
                    <a href="{{ route('daftar') }}" class="btn bg-secondary px-6 py-3 text-secondary-foreground hover:bg-secondary-hover" wire:navigate>
                        Daftar &amp; Mulai Melapor
                    </a>
                @endauth

                <a href="{{ route('informasi') }}" class="btn bg-card px-6 py-3 text-primary hover:bg-muted" wire:navigate>
                    Lihat Informasi Laporan
                </a>
                <a href="{{ route('peta') }}" class="btn border border-primary-foreground/50 px-6 py-3 text-primary-foreground hover:bg-primary-hover" wire:navigate>
                    Buka Peta Laporan
                </a>
            </div>
        </div>
    </section>

    {{-- Cara kerja --}}
    <section>
        <h2 class="text-center text-xl font-black tracking-tight text-foreground sm:text-2xl">Bagaimana Cara Kerjanya?</h2>
        <p class="mx-auto mt-2 max-w-2xl text-center text-sm text-muted-foreground">
            Empat langkah, dari foto kerusakan sampai bukti perbaikan yang bisa Anda nilai sendiri.
        </p>

        <ol class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['1', 'Lapor', 'Unggah foto kerusakan, tandai titiknya di peta Bali, lalu pilih kategori.', 'primary'],
                ['2', 'Diteruskan Otomatis', 'Sistem menentukan instansi tujuan dari kategori dan kabupaten/kota titik laporan.', 'info'],
                ['3', 'Dipantau SLA', 'Petugas diingatkan sebelum tenggat; laporan yang lewat batas dieskalasi dan tampil di daftar terlambat publik.', 'secondary'],
                ['4', 'Ditutup dengan Bukti', 'Foto "sesudah" wajib diunggah sebelum laporan ditutup, lalu Anda memberi rating.', 'success'],
            ] as [$step, $judul, $isi, $tone])
                <li class="card group relative p-5 transition hover:-translate-y-1 hover:shadow-md">
                    <span @class([
                        'inline-flex h-10 w-10 items-center justify-center rounded-xl text-base font-black',
                        'bg-primary text-primary-foreground' => $tone === 'primary',
                        'bg-info text-info-foreground' => $tone === 'info',
                        'bg-secondary text-secondary-foreground' => $tone === 'secondary',
                        'bg-success text-success-foreground' => $tone === 'success',
                    ])>{{ $step }}</span>
                    <h3 class="mt-3 font-bold text-foreground">{{ $judul }}</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-muted-foreground">{{ $isi }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Laporan terbaru --}}
    <section>
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-xl font-black tracking-tight text-foreground sm:text-2xl">Laporan Terbaru</h2>
                <p class="mt-1 text-sm text-muted-foreground">Identitas pelapor tidak ditampilkan.</p>
            </div>
            <a href="{{ route('informasi') }}" class="btn-secondary" wire:navigate>Lihat Semua</a>
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($latest as $report)
                <x-report-card :report="$report" />
            @empty
                <div class="card col-span-full p-10 text-center">
                    <p class="font-semibold text-foreground">Belum ada laporan masuk</p>
                    <p class="mt-1 text-sm text-muted-foreground">Jadilah warga pertama yang melaporkan kerusakan di daerah Anda.</p>
                </div>
            @endforelse
        </div>
    </section>

    {{-- Ajakan menutup halaman --}}
    <section class="overflow-hidden rounded-2xl border border-border bg-card p-6 sm:p-10">
        <div class="flex flex-col items-start justify-between gap-6 lg:flex-row lg:items-center">
            <div class="max-w-2xl">
                <h2 class="text-xl font-black tracking-tight text-foreground sm:text-2xl">
                    Jalan rusak di depan rumah Anda bukan hal biasa.
                </h2>
                <p class="mt-2 text-sm text-muted-foreground sm:text-base">
                    Satu laporan yang tercatat jauh lebih kuat daripada seratus keluhan yang hanya jadi obrolan.
                    Laporkan sekarang, dan pantau siapa yang bertanggung jawab menyelesaikannya.
                </p>
            </div>

            <div class="flex w-full shrink-0 flex-col gap-3 sm:w-auto sm:flex-row">
                @auth
                    <a href="{{ route('laporan.buat') }}" class="btn-primary px-6 py-3" wire:navigate>Buat Laporan</a>
                @else
                    <a href="{{ route('daftar') }}" class="btn-primary px-6 py-3" wire:navigate>Daftar sebagai Warga</a>
                    <a href="{{ route('daftar.instansi') }}" class="btn-secondary px-6 py-3" wire:navigate>Daftar sebagai Instansi</a>
                @endauth
            </div>
        </div>
    </section>
</div>
