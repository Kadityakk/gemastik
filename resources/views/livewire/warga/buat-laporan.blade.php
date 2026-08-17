<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-2">

        {{-- Kepala formulir + bilah progres pengisian --}}
        <div class="card overflow-hidden">
            <div class="border-b border-border bg-primary px-5 py-6 text-primary-foreground sm:px-6">
                <h1 class="text-xl font-black tracking-tight sm:text-2xl">Buat Laporan</h1>
                <p class="mt-1 max-w-lg text-sm text-primary-foreground/85">
                    Laporkan kerusakan fasilitas jalan di sekitar Anda. Laporan diteruskan otomatis ke instansi
                    berwenang di kabupaten/kota tempat kerusakan berada.
                </p>

                <div class="mt-5">
                    <div class="flex items-center justify-between text-xs font-semibold text-primary-foreground/85">
                        <span>Kelengkapan laporan</span>
                        <span>{{ $completedSteps }} dari 4 bagian</span>
                    </div>
                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-primary-hover">
                        <div class="h-full rounded-full bg-card transition-all duration-500"
                             style="width: {{ $completedSteps / 4 * 100 }}%"></div>
                    </div>
                </div>
            </div>

            <form wire:submit="simpan" class="space-y-6 p-5 sm:p-6">

                {{-- 1. Apa yang rusak --}}
                <fieldset class="space-y-4">
                    <legend class="flex items-center gap-2 text-sm font-bold text-foreground">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-primary-soft text-xs font-black text-primary">1</span>
                        Apa yang rusak?
                    </legend>

                    <div>
                        <label class="label" for="title">Judul Laporan</label>
                        <input id="title" type="text" class="input" wire:model.blur="title"
                               placeholder="Jalan berlubang parah di depan SDN 5 Denpasar">
                        @error('title') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="label" for="description">Isi Laporan</label>
                        <textarea id="description" rows="4" class="input" wire:model.blur="description"
                                  placeholder="Jelaskan kondisi kerusakan sedetail mungkin: seberapa besar, sejak kapan, dan bahayanya bagi pengguna jalan."></textarea>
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
                            <span class="label">Tingkat Kerusakan</span>
                            {{-- Tombol pilihan, bukan <select>: satu ketukan di ponsel. --}}
                            <div class="grid grid-cols-3 gap-2">
                                @foreach ([['ringan', 'Ringan'], ['sedang', 'Sedang'], ['berat', 'Berat']] as [$value, $label])
                                    <button type="button" wire:click="$set('damage_level', '{{ $value }}')"
                                            @class([
                                                'rounded-lg border px-2 py-2 text-sm font-semibold transition',
                                                'border-primary bg-primary text-primary-foreground' => $damage_level === $value,
                                                'border-border bg-card text-muted-foreground hover:border-primary hover:bg-primary-soft' => $damage_level !== $value,
                                            ])>
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>
                            @error('damage_level') <p class="error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </fieldset>

                {{-- 2. Di mana --}}
                <fieldset class="space-y-3 border-t border-border pt-6">
                    <legend class="flex items-center gap-2 text-sm font-bold text-foreground">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-primary-soft text-xs font-black text-primary">2</span>
                        Di mana lokasinya?
                    </legend>

                    <div wire:ignore
                         x-data
                         x-init="createLocationPicker($refs.map, {
                             latitude: @js($latitude),
                             longitude: @js($longitude),
                             onPick: (lat, lng) => $wire.setLocation(lat, lng),
                         })">
                        <div x-ref="map" class="map-canvas"></div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        @if ($latitude && $longitude)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-success-soft px-2.5 py-1 font-semibold text-success">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                                </svg>
                                Titik terpilih: {{ number_format($latitude, 6) }}, {{ number_format($longitude, 6) }}
                            </span>
                        @else
                            <span class="text-muted-foreground">Klik peta atau geser pin untuk menentukan titik kerusakan.</span>
                        @endif
                    </div>

                    @error('latitude') <p class="error">{{ $message }}</p> @enderror
                    @error('longitude') <p class="error">{{ $message }}</p> @enderror

                    <div>
                        <label class="label" for="address_text">Alamat</label>
                        <input id="address_text" type="text" class="input" wire:model.blur="address_text"
                               placeholder="Terisi otomatis dari peta, bisa Anda perbaiki">
                        <p wire:loading wire:target="setLocation" class="mt-1 text-xs font-semibold text-primary">
                            Mencari alamat dari titik yang Anda tandai…
                        </p>
                        @error('address_text') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="label" for="agency_id">Instansi Tujuan</label>
                        <select id="agency_id" class="input" wire:model.live="agency_id">
                            <option value="">Otomatis — teruskan ke instansi berwenang</option>
                            @foreach ($agencyGroups as $regencyLabel => $agencies)
                                <optgroup label="{{ $regencyLabel }}">
                                    @foreach ($agencies as $agency)
                                        <option value="{{ $agency->id }}">{{ $agency->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>

                        @if (! $agency_id)
                            <p class="mt-1 text-xs text-muted-foreground">
                                @if ($suggestedAgency)
                                    Laporan akan diteruskan ke <span class="font-semibold text-foreground">{{ $suggestedAgency->name }}</span>.
                                    Ubah hanya bila Anda yakin instansi lain yang berwenang.
                                @else
                                    Pilih kategori dan titik lokasi lebih dulu, atau tentukan sendiri instansi tujuannya.
                                @endif
                            </p>
                        @endif

                        @error('agency_id') <p class="error">{{ $message }}</p> @enderror
                    </div>
                </fieldset>

                {{-- 3. Bukti foto --}}
                <fieldset class="space-y-3 border-t border-border pt-6">
                    <legend class="flex items-center gap-2 text-sm font-bold text-foreground">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-primary-soft text-xs font-black text-primary">3</span>
                        Foto kerusakan
                    </legend>

                    <label for="photos"
                           class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-border bg-muted px-4 py-8 text-center transition hover:border-primary hover:bg-primary-soft">
                        <svg class="h-9 w-9 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-.41-8.98 6 6 0 0 1 11.64-2.02 4.5 4.5 0 0 1 .27 8.98" />
                        </svg>
                        <span class="mt-2 text-sm font-semibold text-foreground">Pilih atau jatuhkan foto di sini</span>
                        <span class="mt-0.5 text-xs text-muted-foreground">
                            JPG, JPEG, PNG, atau WEBP &middot; maksimal {{ config('baiki.photos.max_per_report') }} foto,
                            {{ number_format(config('baiki.photos.max_size_kb') / 1024, 1) }} MB per foto
                        </span>
                        <input id="photos" type="file" class="sr-only" wire:model="photos" multiple
                               accept="image/jpeg,image/png,image/webp">
                    </label>

                    <div wire:loading wire:target="photos" class="flex items-center gap-2 text-xs font-semibold text-primary">
                        <span class="h-2 w-2 animate-ping rounded-full bg-primary"></span>
                        Mengunggah foto…
                    </div>

                    @error('photos') <p class="error">{{ $message }}</p> @enderror
                    @error('photos.*') <p class="error">{{ $message }}</p> @enderror

                    @if ($photos)
                        <ul class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                            @foreach ($photos as $index => $photo)
                                <li class="group relative aspect-square overflow-hidden rounded-lg border border-border">
                                    <img src="{{ $photo->temporaryUrl() }}" alt="Pratinjau foto {{ $index + 1 }}"
                                         class="h-full w-full object-cover">
                                    <button type="button" wire:click="hapusFoto({{ $index }})"
                                            class="absolute top-1 right-1 inline-flex h-6 w-6 items-center justify-center rounded-full bg-foreground/70 text-primary-foreground transition hover:bg-destructive"
                                            aria-label="Hapus foto {{ $index + 1 }}">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                        <p class="text-xs font-medium text-success">{{ count($photos) }} foto siap dikirim.</p>
                    @endif
                </fieldset>

                <div class="border-t border-border pt-5">
                    <button type="submit" class="btn-primary w-full py-3 text-base"
                            wire:loading.attr="disabled" wire:target="simpan,photos">
                        <span wire:loading.remove wire:target="simpan">Kirim Laporan</span>
                        <span wire:loading wire:target="simpan">Mengirim…</span>
                    </button>
                    <p class="mt-2 text-center text-xs text-muted-foreground">
                        Dengan mengirim, Anda menyatakan laporan ini benar dan dapat dipertanggungjawabkan.
                    </p>
                </div>
            </form>
        </div>
    </div>

    <aside class="lg:sticky lg:top-24 lg:self-start">
        <div class="card p-5">
            <h2 class="text-sm font-bold text-foreground">Laporan Serupa di Sekitar</h2>

            @error('gabung') <p class="error">{{ $message }}</p> @enderror

            @if ($similarReports->isEmpty())
                <p class="mt-2 text-sm text-muted-foreground">
                    Belum ada laporan serupa terdeteksi. Pilih kategori dan titik lokasi untuk mengecek.
                </p>
            @else
                <p class="mt-2 text-sm text-muted-foreground">
                    Kerusakan ini sepertinya sudah dilaporkan. Bergabung sebagai pelapor tambahan memperkuat
                    sinyal urgensi ke instansi tanpa membuat laporan ganda.
                </p>

                <ul class="mt-3 space-y-3">
                    @foreach ($similarReports as $similar)
                        <li class="rounded-lg border border-border p-3 transition hover:border-primary">
                            <p class="text-sm font-semibold text-foreground">{{ $similar->title }}</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                {{ round($similar->distance_meters) }} m dari titik Anda &middot;
                                dilaporkan oleh {{ $similar->reporter_count }} warga
                            </p>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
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
    </aside>
</div>
