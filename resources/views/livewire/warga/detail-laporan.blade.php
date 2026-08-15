<div x-data="{ lightbox: null }" class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <div class="card p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-foreground">{{ $root->title }}</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ $root->category?->name }} &middot; {{ $root->agency?->name }} &middot;
                        Dibuat {{ $root->created_at->translatedFormat('d M Y, H:i') }}
                    </p>
                </div>
                <x-status-badge :status="$root->status" />
            </div>

            @if (! $report->isCanonical())
                <p class="mt-3 rounded-lg bg-info-soft px-3 py-2 text-sm text-info">
                    Anda tercatat sebagai <strong>pelapor tambahan</strong> pada laporan ini.
                </p>
            @endif

            <p class="mt-4 whitespace-pre-line text-sm text-foreground">{{ $root->description }}</p>

            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-muted-foreground uppercase">Alamat</dt>
                    <dd class="text-foreground">{{ $root->address_text ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted-foreground uppercase">Daerah</dt>
                    <dd class="text-foreground">{{ $root->regency?->label() ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted-foreground uppercase">Tingkat Kerusakan</dt>
                    <dd class="text-foreground">{{ $root->damage_level ? ucfirst($root->damage_level) : '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted-foreground uppercase">Jumlah Pelapor</dt>
                    <dd class="text-foreground">{{ $root->reporter_count }} warga</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted-foreground uppercase">Koordinat</dt>
                    <dd class="text-foreground">
                        {{ $root->latitude ? number_format($root->latitude, 6).', '.number_format($root->longitude, 6) : '-' }}
                    </dd>
                </div>
            </dl>
        </div>

        <div class="card p-6">
            <h2 class="text-sm font-bold text-foreground">Progress Penanganan</h2>
            <div class="mt-4">
                <x-progress-steps :progress="$progress" />
            </div>

            @if ($root->statusHistory->isNotEmpty())
                <ul class="mt-5 space-y-2 border-t border-border pt-4 text-sm">
                    @foreach ($root->statusHistory as $history)
                        <li class="flex flex-wrap items-baseline gap-x-2 text-muted-foreground">
                            <span class="font-medium text-foreground">{{ $history->status->label() }}</span>
                            <span class="text-xs text-muted-foreground">
                                {{ $history->changed_at->translatedFormat('d M Y, H:i') }}
                                @if ($history->changedBy) &middot; oleh {{ $history->changedBy->name }} @endif
                            </span>
                            @if ($history->note)
                                <span class="w-full text-xs text-muted-foreground">“{{ $history->note }}”</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="card p-5 sm:p-6">
            <h2 class="text-sm font-bold text-foreground">Bukti Foto</h2>
            <p class="mt-1 text-sm text-muted-foreground">Klik foto untuk memperbesar.</p>

            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                @foreach ([['Sebelum', $root->beforePhotos, 'Tidak ada foto kerusakan.'], ['Sesudah', $root->afterPhotos, 'Belum ada foto perbaikan.']] as [$label, $photos, $emptyText])
                    <div>
                        <p class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">{{ $label }}</p>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            @forelse ($photos as $photo)
                                <button type="button" x-on:click="lightbox = '{{ $photo->url }}'"
                                        class="group overflow-hidden rounded-lg border border-border">
                                    <img src="{{ $photo->url }}" alt="Foto {{ mb_strtolower($label) }} perbaikan"
                                         loading="lazy"
                                         class="h-28 w-full object-cover transition duration-300 group-hover:scale-105">
                                </button>
                            @empty
                                <p class="col-span-2 rounded-lg bg-muted px-3 py-6 text-center text-xs text-muted-foreground">
                                    {{ $emptyText }}
                                </p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <aside class="space-y-6">
        @if ($sudahSelesai)
            <div class="card p-5">
                <h2 class="text-sm font-bold text-foreground">Rating &amp; Feedback</h2>
                <p class="mt-1 text-sm text-muted-foreground">Seberapa puas Anda dengan penanganan laporan ini?</p>

                <form wire:submit="beriRating" class="mt-3 space-y-3">
                    <div>
                        <label class="label" for="rating">Nilai (1-5)</label>
                        <select id="rating" class="input" wire:model="rating">
                            @foreach (range(1, 5) as $value)
                                <option value="{{ $value }}">{{ $value }} ({{ ['Sangat buruk', 'Buruk', 'Cukup', 'Baik', 'Sangat baik'][$value - 1] }})</option>
                            @endforeach
                        </select>
                        @error('rating') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="label" for="feedback_text">Feedback</label>
                        <textarea id="feedback_text" rows="3" class="input" wire:model="feedback_text"></textarea>
                        @error('feedback_text') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn-success w-full">
                        {{ $root->rating ? 'Perbarui Penilaian' : 'Kirim Penilaian' }}
                    </button>
                </form>
            </div>
        @endif

        <livewire:chat-laporan :report="$root" :key="'chat-'.$root->id" />

        <a href="{{ route('informasi.detail', $root) }}" class="btn-secondary w-full" wire:navigate>
            Lihat versi publik laporan
        </a>
    </aside>

    {{-- Lightbox foto --}}
    <div x-show="lightbox" x-cloak x-transition
         class="fixed inset-0 z-50 flex items-center justify-center bg-foreground/80 p-4"
         x-on:click="lightbox = null" x-on:keydown.escape.window="lightbox = null" role="dialog" aria-modal="true">
        <img :src="lightbox" alt="" class="max-h-full max-w-full rounded-lg shadow-2xl">
    </div>
</div>
