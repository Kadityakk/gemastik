<div class="mx-auto max-w-md py-4 sm:py-8">
    <div class="card p-6 sm:p-8">
        <p class="text-xl font-black tracking-tight text-primary">BAIKI</p>

        <h1 class="mt-4 text-2xl font-black tracking-tight text-foreground">Masuk</h1>
        <p class="mt-1 text-sm text-muted-foreground">
            Berlaku untuk warga, petugas, admin instansi, dan superadmin.
        </p>

        <form wire:submit="masuk" class="mt-6 space-y-4">
            <div>
                <label class="label" for="login">Username atau Email</label>
                <input id="login" type="text" class="input" wire:model="login" autocomplete="username" autofocus>
                @error('login') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label" for="password">Password</label>
                <input id="password" type="password" class="input" wire:model="password" autocomplete="current-password">
                @error('password') <p class="error">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-muted-foreground">
                <input type="checkbox" wire:model="remember" class="rounded border-border">
                Ingat saya
            </label>

            <button type="submit" class="btn-primary w-full">
                <span wire:loading.remove wire:target="masuk">Masuk</span>
                <span wire:loading wire:target="masuk">Memproses…</span>
            </button>
        </form>

        <div class="mt-6 space-y-1 border-t border-border pt-4 text-sm text-muted-foreground">
            <p>Belum punya akun? <a href="{{ route('daftar') }}" class="font-semibold text-primary" wire:navigate>Daftar sebagai warga</a></p>
            <p>Mewakili instansi? <a href="{{ route('daftar.instansi') }}" class="font-semibold text-primary" wire:navigate>Daftar instansi</a></p>
        </div>
    </div>
</div>
