<div class="mx-auto max-w-3xl">
    @if ($submitted)
        <div class="card p-8 text-center">
            <h1 class="text-xl font-bold text-foreground">Pendaftaran Terkirim</h1>
            <p class="mx-auto mt-2 max-w-xl text-sm text-muted-foreground">
                Status instansi Anda saat ini <strong>Menunggu Verifikasi</strong>. Superadmin platform akan
                memeriksa dokumen legalitas yang Anda unggah. Setelah disetujui, PIC bisa masuk dan menambahkan
                akun petugas lapangan.
            </p>
            <a href="{{ route('masuk') }}" class="btn-primary mt-6" wire:navigate>Kembali ke Halaman Masuk</a>
        </div>
    @else
        <div class="card p-6 sm:p-8">
            <p class="text-xl font-black tracking-tight text-primary">BAIKI</p>

            <h1 class="mt-4 text-2xl font-black tracking-tight text-foreground">Daftar sebagai Instansi</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Akun instansi punya kewenangan menerima dan menolak laporan warga, sehingga pendaftaran wajib
                melalui verifikasi manual superadmin platform sebelum bisa dipakai.
            </p>

            <form wire:submit="daftar" class="mt-6 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label" for="name">Nama Instansi</label>
                    <input id="name" type="text" class="input" wire:model="name"
                           placeholder="Dinas Pekerjaan Umum dan Penataan Ruang Kabupaten Gianyar">
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="agency_type">Jenis/Kategori Instansi</label>
                    <select id="agency_type" class="input" wire:model="agency_type">
                        @foreach ($agencyTypes as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
                        @endforeach
                    </select>
                    @error('agency_type') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="regency">Wilayah Kerja (Kabupaten/Kota)</label>
                    <select id="regency" class="input" wire:model="regency">
                        <option value="">Pilih kabupaten/kota</option>
                        @foreach ($regencies as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-muted-foreground">BAIKI melayani Provinsi Bali.</p>
                    @error('regency') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <span class="label">Kategori Laporan yang Ditangani</span>
                    <div class="grid gap-2 rounded-lg border border-border p-3 sm:grid-cols-3">
                        @foreach ($categories as $category)
                            <label class="flex items-center gap-2 text-sm text-foreground">
                                <input type="checkbox" value="{{ $category->id }}" wire:model="category_ids"
                                       class="rounded border-border">
                                {{ $category->name }}
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-1 text-xs text-muted-foreground">Dipakai sebagai dasar auto-routing laporan ke instansi Anda.</p>
                    @error('category_ids') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="label" for="address">Alamat Kantor</label>
                    <textarea id="address" rows="2" class="input" wire:model="address"></textarea>
                    @error('address') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="pic_name">Nama Penanggung Jawab (PIC)</label>
                    <input id="pic_name" type="text" class="input" wire:model="pic_name">
                    @error('pic_name') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="pic_position">Jabatan PIC</label>
                    <input id="pic_position" type="text" class="input" wire:model="pic_position">
                    @error('pic_position') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="official_email">Email Resmi Instansi</label>
                    <input id="official_email" type="email" class="input" wire:model="official_email"
                           placeholder="dinas@gianyarkab.go.id">
                    @error('official_email') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="official_phone">Nomor Telepon/WhatsApp Resmi</label>
                    <input id="official_phone" type="text" class="input" wire:model="official_phone">
                    @error('official_phone') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="username">Username</label>
                    <input id="username" type="text" class="input" wire:model="username">
                    @error('username') <p class="error">{{ $message }}</p> @enderror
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

                <div class="sm:col-span-2">
                    <label class="label" for="legal_document">Dokumen Legalitas/SK Penunjukan</label>
                    <input id="legal_document" type="file" class="input" wire:model="legal_document" accept=".pdf,.jpg,.jpeg,.png">
                    <p class="mt-1 text-xs text-muted-foreground">PDF atau gambar, maksimal 5 MB. Wajib, menjadi dasar verifikasi superadmin.</p>
                    <div wire:loading wire:target="legal_document" class="mt-1 text-xs text-primary">Mengunggah dokumen…</div>
                    @error('legal_document') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <button type="submit" class="btn-primary w-full">
                        <span wire:loading.remove wire:target="daftar">Kirim Pendaftaran</span>
                        <span wire:loading wire:target="daftar">Memproses…</span>
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
