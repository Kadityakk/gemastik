<div class="mx-auto max-w-2xl">
    <div class="card p-6">
        <h1 class="text-xl font-bold text-slate-900">Daftar sebagai Warga</h1>
        <p class="mt-1 text-sm text-slate-600">
            Setelah mendaftar Anda bisa melapor kerusakan jalan dan memantau progressnya.
        </p>

        <form wire:submit="daftar" class="mt-6 grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="label" for="name">Nama Lengkap</label>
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
                <label class="label" for="password">Password</label>
                <input id="password" type="password" class="input" wire:model="password">
                @error('password') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label" for="password_confirmation">Konfirmasi Password</label>
                <input id="password_confirmation" type="password" class="input" wire:model="password_confirmation">
            </div>

            <div>
                <label class="label" for="gender">Jenis Kelamin</label>
                <select id="gender" class="input" wire:model="gender">
                    <option value="laki-laki">Laki-laki</option>
                    <option value="perempuan">Perempuan</option>
                </select>
                @error('gender') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label" for="origin_city">Asal (Kota/Kabupaten Domisili)</label>
                <input id="origin_city" type="text" class="input" wire:model="origin_city">
                @error('origin_city') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label class="label" for="phone">Nomor Telepon</label>
                <input id="phone" type="text" class="input" wire:model="phone" placeholder="08xxxxxxxxxx">
                <p class="mt-1 text-xs text-slate-500">Dipakai juga untuk notifikasi WhatsApp.</p>
                @error('phone') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <button type="submit" class="btn-primary w-full">
                    <span wire:loading.remove wire:target="daftar">Daftar</span>
                    <span wire:loading wire:target="daftar">Memproses…</span>
                </button>
            </div>
        </form>

        <p class="mt-6 border-t border-slate-200 pt-4 text-sm text-slate-600">
            Sudah punya akun? <a href="{{ route('masuk') }}" class="font-semibold text-sky-700" wire:navigate>Masuk di sini</a>
        </p>
    </div>
</div>
