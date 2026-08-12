<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <div class="card p-6">
            <h1 class="text-xl font-bold text-slate-900">Buat Laporan</h1>
            <p class="mt-1 text-sm text-slate-600">
                Laporkan kerusakan fasilitas umum di sekitar anda.
            </p>

            <form wire:submit="simpan" class="mt-6 space-y-4">
                <div>
                    <label class="label" for="title">Judul Laporan</label>
                    <input id="title" type="text" class="input" wire:model="title"
                           placeholder="Jalan berlubang parah di depan SDN 05">
                    @error('title') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="description">Isi Laporan</label>
                    <textarea id="description" rows="4" class="input" wire:model="description"
                              placeholder="Jelaskan kondisi kerusakan sedetail mungkin."></textarea>
                    @error('description') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="category_id">Kategori Laporan</label>
                        <select id="category_id" class="input" wire:model.live="category_id">
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="label" for="agency_id">Instansi Tujuan</label>
                        <select id="agency_id" class="input" wire:model="agency_id">
                            <option value="">Otomatis dari kategori</option>
                            @foreach ($agencies as $agency)
                                <option value="{{ $agency->id }}">{{ $agency->name }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Disarankan otomatis, tetap bisa Anda ubah.</p>
                        @error('agency_id') <p class="error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="label" for="damage_level">Tingkat Kerusakan</label>
                    <select id="damage_level" class="input" wire:model="damage_level">
                        <option value="">Tidak ditentukan</option>
                        <option value="ringan">Ringan</option>
                        <option value="sedang">Sedang</option>
                        <option value="berat">Berat</option>
                    </select>
                    @error('damage_level') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <span class="label">Lokasi Fasilitas</span>
                    <div wire:ignore
                         x-data
                         x-init="createLocationPicker($refs.map, {
                             latitude: @js($latitude),
                             longitude: @js($longitude),
                             onPick: (lat, lng) => $wire.setLocation(lat, lng),
                         })">
                        <div x-ref="map" class="map-canvas"></div>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Klik peta atau geser pin untuk menentukan titik kerusakan.
                        @if ($latitude && $longitude)
                            <span class="font-medium text-slate-700">
                                Titik terpilih: {{ number_format($latitude, 6) }}, {{ number_format($longitude, 6) }}
                            </span>
                        @endif
                    </p>
                    @error('latitude') <p class="error">{{ $message }}</p> @enderror
                    @error('longitude') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="address_text">Alamat</label>
                    <input id="address_text" type="text" class="input" wire:model="address_text"
                           placeholder="Terisi otomatis dari peta, bisa Anda perbaiki">
                    @error('address_text') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="photos">Foto Kerusakan</label>
                    <input id="photos" type="file" class="input" wire:model="photos" multiple accept="image/*">
                    <p class="mt-1 text-xs text-slate-500">Minimal 1 foto, maksimal {{ config('baiki.photos.max_per_report') }} foto.</p>
                    <div wire:loading wire:target="photos" class="mt-1 text-xs text-sky-700">Mengunggah foto…</div>
                    @error('photos') <p class="error">{{ $message }}</p> @enderror
                    @error('photos.*') <p class="error">{{ $message }}</p> @enderror

                    @if ($photos)
                        <p class="mt-2 text-xs font-medium text-emerald-700">{{ count($photos) }} foto siap dikirim.</p>
                    @endif
                </div>

                <button type="submit" class="btn-primary w-full">
                    <span wire:loading.remove wire:target="simpan">Kirim Laporan</span>
                    <span wire:loading wire:target="simpan">Mengirim…</span>
                </button>
            </form>
        </div>
    </div>

    <aside class="space-y-4">
        <div class="card p-5">
            <h2 class="text-sm font-bold text-slate-900">Laporan Serupa di Sekitar</h2>

            @error('gabung') <p class="error">{{ $message }}</p> @enderror

            @if ($similarReports->isEmpty())
                <p class="mt-2 text-sm text-slate-600">
                    Belum ada laporan serupa terdeteksi. Pilih kategori dan titik lokasi untuk mengecek.
                </p>
            @else
                <p class="mt-2 text-sm text-slate-600">
                    Kerusakan ini sepertinya sudah dilaporkan. Bergabung sebagai pelapor tambahan memperkuat
                    sinyal urgensi ke instansi tanpa membuat laporan ganda.
                </p>

                <ul class="mt-3 space-y-3">
                    @foreach ($similarReports as $similar)
                        <li class="rounded-lg border border-slate-200 p-3">
                            <p class="text-sm font-semibold text-slate-900">{{ $similar->title }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ round($similar->distance_meters) }} m dari titik Anda &middot;
                                dilaporkan oleh {{ $similar->reporter_count }} warga
                            </p>
                            <div class="mt-2 flex items-center gap-2">
                                <x-status-badge :status="$similar->status" />
                                <button type="button" class="btn-secondary px-2 py-1 text-xs"
                                        wire:click="gabung({{ $similar->id }})">
                                    Gabung sebagai pelapor
                                </button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="card bg-sky-50 p-5 text-sm text-sky-900">
            <p class="font-semibold">Kenapa lokasi & foto wajib?</p>
            <p class="mt-1">
                Titik lokasi dipakai untuk mendeteksi laporan ganda dan menampilkan sebaran kerusakan di peta
                publik, sedangkan foto menjadi bukti kondisi "sebelum" yang dibandingkan dengan hasil perbaikan.
            </p>
        </div>
    </aside>
</div>
