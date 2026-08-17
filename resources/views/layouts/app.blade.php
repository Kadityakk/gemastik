@php
    use App\Enums\UserRole;

    $user = auth()->user();
    $role = $user?->role();

    /*
     * Satu sumber daftar menu untuk desktop dan mobile — panel mobile hanya
     * mengulang array yang sama, sehingga tidak ada menu yang lupa disalin.
     */
    $navLinks = collect([
        ['route' => 'beranda', 'label' => 'Beranda'],
        ['route' => 'informasi', 'label' => 'Informasi Laporan'],
        ['route' => 'peta', 'label' => 'Peta Laporan'],
        ['route' => 'kinerja', 'label' => 'Rapor Kinerja'],
    ]);

    if ($role === UserRole::Warga) {
        $navLinks = $navLinks->push(
            ['route' => 'laporan.buat', 'label' => 'Buat Laporan'],
            ['route' => 'laporan.riwayat', 'label' => 'Laporan Saya'],
        );
    }

    if (in_array($role, [UserRole::Petugas, UserRole::AdminInstansi], true)) {
        $navLinks = $navLinks->push(['route' => 'instansi.laporan', 'label' => 'Laporan Masuk']);
    }

    if ($role === UserRole::AdminInstansi) {
        $navLinks = $navLinks->push(['route' => 'instansi.petugas', 'label' => 'Petugas']);
    }

    if ($role === UserRole::Superadmin) {
        $navLinks = $navLinks->push(['route' => 'superadmin.instansi', 'label' => 'Verifikasi Instansi']);
    }
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' | BAIKI' : 'BAIKI, Lapor Infrastruktur Jalan Bali' }}</title>

    {{-- Ikon tab: wordmark BAIKI. SVG untuk browser modern, .ico sebagai cadangan. --}}
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="alternate icon" href="/favicon.ico" sizes="16x16 32x32 48x48">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    {{-- Ruang lingkup wilayah dibaca peta Leaflet di resources/js/app.js. --}}
    <script>window.BAIKI = @json(['region' => config('baiki.region')]);</script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full flex-col bg-background font-sans text-foreground antialiased">

<header class="sticky top-0 z-40 border-b border-border bg-card">
    <nav x-data="{ open: false }" class="shell-wide">
        <div class="flex h-20 items-center gap-8">
            <a href="{{ route('beranda') }}" class="shrink-0 text-2xl font-black tracking-tight text-primary" wire:navigate>
                BAIKI
            </a>

            <div class="hidden flex-1 items-center gap-1 xl:flex">
                @foreach ($navLinks as $link)
                    <a href="{{ route($link['route']) }}" wire:navigate
                       @class([
                           'rounded-lg px-3 py-2.5 text-base font-semibold whitespace-nowrap transition 2xl:px-4',
                           'bg-primary-soft text-primary' => request()->routeIs($link['route']),
                           'text-muted-foreground hover:bg-muted hover:text-foreground' => ! request()->routeIs($link['route']),
                       ])>
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </div>

            <div class="ml-auto flex items-center gap-3">
                @auth
                    {{-- Menu profil: ikon inisial berwarna sesuai role. --}}
                    <div x-data="{ menu: false }" class="relative" x-on:keydown.escape.window="menu = false">
                        <button type="button" x-on:click="menu = ! menu"
                                class="flex items-center gap-2 rounded-full border border-border py-1.5 pr-3 pl-1.5 transition hover:border-primary hover:bg-primary-soft"
                                :aria-expanded="menu" aria-haspopup="true">
                            <x-user-avatar :user="$user" size="md" />
                            <span class="hidden max-w-[11rem] truncate text-base font-semibold text-foreground sm:inline">
                                {{ $user->name }}
                            </span>
                            <svg class="h-5 w-5 text-muted-foreground transition" :class="menu && 'rotate-180'"
                                 viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                            </svg>
                        </button>

                        <div x-show="menu" x-cloak x-transition.origin.top.right
                             x-on:click.outside="menu = false"
                             class="absolute right-0 z-50 mt-3 w-72 overflow-hidden rounded-xl border border-border bg-card shadow-lg">
                            <div class="flex items-center gap-3 border-b border-border bg-muted px-4 py-4">
                                <x-user-avatar :user="$user" size="md" />
                                <div class="min-w-0">
                                    <p class="truncate text-base font-bold text-foreground">{{ $user->name }}</p>
                                    <p class="truncate text-sm text-muted-foreground">{{ $role?->label() }}</p>
                                    @if ($user->agency)
                                        <p class="truncate text-sm text-muted-foreground">{{ $user->agency->coverage_area }}</p>
                                    @endif
                                </div>
                            </div>

                            <a href="{{ $role?->dashboard() ?? route('beranda') }}" wire:navigate
                               class="block px-4 py-3 text-base text-foreground transition hover:bg-muted">
                                Dashboard Saya
                            </a>

                            @if ($role === UserRole::Warga)
                                <a href="{{ route('laporan.buat') }}" wire:navigate
                                   class="block px-4 py-3 text-base text-foreground transition hover:bg-muted">
                                    Buat Laporan
                                </a>
                            @endif

                            <form method="POST" action="{{ route('keluar') }}" class="border-t border-border">
                                @csrf
                                <button type="submit"
                                        class="w-full px-4 py-3 text-left text-base font-semibold text-destructive transition hover:bg-destructive-soft">
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('masuk') }}" class="btn-secondary hidden px-5 py-2.5 text-base sm:inline-flex" wire:navigate>Masuk</a>
                    <a href="{{ route('daftar') }}" class="btn-primary px-5 py-2.5 text-base" wire:navigate>Daftar</a>
                @endauth

                <button type="button" x-on:click="open = ! open"
                        class="inline-flex items-center justify-center rounded-lg p-2 text-muted-foreground transition hover:bg-muted xl:hidden"
                        :aria-expanded="open" aria-label="Buka menu navigasi">
                    <svg x-show="! open" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                    </svg>
                    <svg x-show="open" x-cloak class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <div x-show="open" x-cloak x-collapse class="border-t border-border pb-4 xl:hidden">
            <div class="flex flex-col gap-0.5 py-3">
                @foreach ($navLinks as $link)
                    <a href="{{ route($link['route']) }}" wire:navigate x-on:click="open = false"
                       @class([
                           'rounded-lg px-4 py-3 text-base font-semibold transition',
                           'bg-primary-soft text-primary' => request()->routeIs($link['route']),
                           'text-muted-foreground hover:bg-muted' => ! request()->routeIs($link['route']),
                       ])>
                        {{ $link['label'] }}
                    </a>
                @endforeach

                @guest
                    <a href="{{ route('masuk') }}" wire:navigate x-on:click="open = false"
                       class="rounded-lg px-4 py-3 text-base font-semibold text-muted-foreground hover:bg-muted">Masuk</a>
                @endguest
            </div>
        </div>
    </nav>
</header>

<main class="shell flex-1 py-8 sm:py-10">
    @if (session('status'))
        <div class="mb-4 flex items-start gap-3 rounded-xl border border-success/30 bg-success-soft px-4 py-3 text-sm text-success">
            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="mb-4 flex items-start gap-3 rounded-xl border border-destructive/30 bg-destructive-soft px-4 py-3 text-sm text-destructive">
            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{ $slot }}
</main>

<x-app-footer />

</body>
</html>
