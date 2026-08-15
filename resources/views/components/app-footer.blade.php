@php
    use App\Enums\BaliRegency;

    $regencies = BaliRegency::sorted();
@endphp

<footer class="mt-16 border-t border-border bg-card">
    <div class="shell grid gap-10 py-12 lg:grid-cols-12 lg:gap-8">

        <div class="lg:col-span-4">
            <p class="text-xl font-black tracking-tight text-primary">BAIKI</p>
            <p class="mt-3 max-w-sm text-sm leading-relaxed text-muted-foreground">
                Platform pelaporan dan akuntabilitas perbaikan infrastruktur jalan di Provinsi Bali.
                Setiap laporan warga punya instansi tujuan, batas waktu penanganan, dan jejak status
                yang bisa dilihat siapa saja.
            </p>

            <p class="mt-4 inline-flex items-center gap-2 rounded-full bg-primary-soft px-3 py-1 text-xs font-semibold text-primary">
                <span class="h-1.5 w-1.5 rounded-full bg-primary"></span>
                Ruang lingkup: 9 kabupaten/kota se-Bali
            </p>
        </div>

        <div class="lg:col-span-2">
            <h2 class="text-xs font-bold tracking-wider text-foreground uppercase">Jelajahi</h2>
            <ul class="mt-4 space-y-2.5 text-sm text-muted-foreground">
                <li><a href="{{ route('beranda') }}" class="hover:text-primary" wire:navigate>Beranda</a></li>
                <li><a href="{{ route('informasi') }}" class="hover:text-primary" wire:navigate>Informasi Laporan</a></li>
                <li><a href="{{ route('peta') }}" class="hover:text-primary" wire:navigate>Peta Laporan</a></li>
                <li><a href="{{ route('kinerja') }}" class="hover:text-primary" wire:navigate>Rapor Kinerja</a></li>
            </ul>
        </div>

        <div class="lg:col-span-2">
            <h2 class="text-xs font-bold tracking-wider text-foreground uppercase">Akun</h2>
            <ul class="mt-4 space-y-2.5 text-sm text-muted-foreground">
                @auth
                    <li><a href="{{ auth()->user()->role()?->dashboard() ?? route('beranda') }}" class="hover:text-primary" wire:navigate>Dashboard Saya</a></li>
                    @if (auth()->user()->hasRoleOf(\App\Enums\UserRole::Warga))
                        <li><a href="{{ route('laporan.buat') }}" class="hover:text-primary" wire:navigate>Buat Laporan</a></li>
                        <li><a href="{{ route('laporan.riwayat') }}" class="hover:text-primary" wire:navigate>Laporan Saya</a></li>
                    @endif
                @else
                    <li><a href="{{ route('masuk') }}" class="hover:text-primary" wire:navigate>Masuk</a></li>
                    <li><a href="{{ route('daftar') }}" class="hover:text-primary" wire:navigate>Daftar Warga</a></li>
                    <li><a href="{{ route('daftar.instansi') }}" class="hover:text-primary" wire:navigate>Daftar Instansi</a></li>
                @endauth
            </ul>
        </div>

        <div class="lg:col-span-4">
            <h2 class="text-xs font-bold tracking-wider text-foreground uppercase">Wilayah Layanan</h2>
            <ul class="mt-4 flex flex-wrap gap-1.5">
                @foreach ($regencies as $regency)
                    <li>
                        <a href="{{ route('informasi', ['regency' => $regency->value]) }}" wire:navigate
                           class="inline-flex rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground transition hover:bg-primary-soft hover:text-primary">
                            {{ $regency->shortLabel() }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="border-t border-border">
        <div class="shell flex flex-col gap-2 py-5 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ now()->year }} BAIKI. Dibuat untuk warga Bali.</p>
            <p>Data peta &copy; kontributor OpenStreetMap.</p>
        </div>
    </div>
</footer>
