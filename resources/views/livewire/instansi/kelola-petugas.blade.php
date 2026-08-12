<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <div class="card p-6">
            <h1 class="text-xl font-bold text-slate-900">Tim {{ auth()->user()->agency?->name }}</h1>
            <p class="text-sm text-slate-600">Akun yang bisa menindaklanjuti laporan atas nama instansi ini.</p>

            <table class="mt-5 w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="pb-2">Nama</th>
                        <th class="pb-2">Username</th>
                        <th class="pb-2">Peran</th>
                        <th class="pb-2">Kontak</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($staff as $member)
                        <tr>
                            <td class="py-2 font-medium text-slate-800">{{ $member->name }}</td>
                            <td class="py-2 text-slate-600">{{ $member->username }}</td>
                            <td class="py-2 text-slate-600">{{ $member->role()?->label() }}</td>
                            <td class="py-2 text-slate-600">{{ $member->phone ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card p-5">
        <h2 class="text-sm font-bold text-slate-900">Tambah Petugas Lapangan</h2>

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
