<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <div class="card p-5 sm:p-6">
            <h1 class="text-xl font-black tracking-tight text-foreground">Tim {{ auth()->user()->agency?->name }}</h1>
            <p class="mt-1 text-sm text-muted-foreground">Akun yang bisa menindaklanjuti laporan atas nama instansi ini.</p>

            {{-- Daftar kartu, bukan tabel: tetap terbaca di layar sempit. --}}
            <ul class="mt-5 divide-y divide-border">
                @foreach ($staff as $member)
                    <li class="flex items-center gap-3 py-3">
                        <x-user-avatar :user="$member" size="md" />

                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-foreground">{{ $member->name }}</p>
                            <p class="truncate text-xs text-muted-foreground">
                                &#64;{{ $member->username }} &middot; {{ $member->phone ?: 'tanpa nomor' }}
                            </p>
                        </div>

                        <span class="shrink-0 rounded-full bg-muted px-2.5 py-0.5 text-xs font-semibold text-muted-foreground">
                            {{ $member->role()?->label() }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="card p-5">
        <h2 class="text-sm font-bold text-foreground">Tambah Petugas Lapangan</h2>

        <form wire:submit="tambah" class="mt-3 space-y-3">
            <div>
                <label class="label" for="name">Nama</label>
                <input id="name" type="text" class="input" wire:model="name">
                @error('name') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label" for="username">Username</label>
                <input id="username" type="text" class="input" wire:model="username">
                @error('username') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label" for="email">Email</label>
                <input id="email" type="email" class="input" wire:model="email">
                @error('email') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label" for="phone">Nomor Telepon</label>
                <input id="phone" type="text" class="input" wire:model="phone">
                @error('phone') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label" for="password">Password</label>
                <input id="password" type="password" class="input" wire:model="password">
                @error('password') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label" for="password_confirmation">Konfirmasi Password</label>
                <input id="password_confirmation" type="password" class="input" wire:model="password_confirmation">
            </div>

            <button type="submit" class="btn-primary w-full">Tambah Petugas</button>
        </form>
    </div>
</div>
