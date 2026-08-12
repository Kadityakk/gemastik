@php
    use App\Enums\UserRole;

    $user = auth()->user();
    $role = $user?->role();
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' | BAIKI' : 'BAIKI' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-slate-50 font-sans text-slate-900 antialiased">

<header class="border-b border-slate-200 bg-white">
    <nav class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3">
        <a href="{{ route('beranda') }}" class="flex items-center gap-2 text-lg font-bold text-sky-700" wire:navigate>
            BAIKI
        </a>

        <div class="flex flex-1 flex-wrap items-center gap-x-4 gap-y-1 text-sm font-medium text-slate-600">
            <a href="{{ route('peta') }}" class="hover:text-sky-700" wire:navigate>Peta Laporan</a>
            <a href="{{ route('kinerja') }}" class="hover:text-sky-700" wire:navigate>Rapor Kinerja</a>

            @if ($role === UserRole::Warga)
                <a href="{{ route('laporan.buat') }}" class="hover:text-sky-700" wire:navigate>Buat Laporan</a>
                <a href="{{ route('laporan.riwayat') }}" class="hover:text-sky-700" wire:navigate>Laporan Saya</a>
            @endif

            @if (in_array($role, [UserRole::Petugas, UserRole::AdminInstansi], true))
                <a href="{{ route('instansi.laporan') }}" class="hover:text-sky-700" wire:navigate>Laporan Masuk</a>
            @endif

            @if ($role === UserRole::AdminInstansi)
                <a href="{{ route('instansi.petugas') }}" class="hover:text-sky-700" wire:navigate>Petugas</a>
            @endif

            @if ($role === UserRole::Superadmin)
                <a href="{{ route('superadmin.instansi') }}" class="hover:text-sky-700" wire:navigate>Verifikasi Instansi</a>
            @endif
        </div>

        <div class="flex items-center gap-3 text-sm">
            @auth
                <span class="hidden text-slate-500 sm:inline">
                    {{ $user->name }} &middot; {{ $role?->label() }}
                </span>
                <form method="POST" action="{{ route('keluar') }}">
                    @csrf
                    <button type="submit" class="btn-secondary">Keluar</button>
                </form>
            @else
                <a href="{{ route('masuk') }}" class="btn-secondary" wire:navigate>Masuk</a>
                <a href="{{ route('daftar') }}" class="btn-primary" wire:navigate>Daftar</a>
            @endauth
        </div>
    </nav>
</header>

<main class="mx-auto w-full max-w-6xl px-4 py-6">
    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    {{ $slot }}
</main>

<footer class="mt-10 border-t border-slate-200 bg-white py-6 text-center text-xs text-slate-500">
    BAIKI, Platform Pelaporan dan Akuntabilitas Perbaikan Infrastruktur Jalan
</footer>

</body>
</html>
