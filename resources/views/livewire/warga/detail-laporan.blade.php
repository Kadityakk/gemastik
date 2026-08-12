<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <div class="card p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">{{ $root->title }}</h1>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $root->category?->name }} &middot; {{ $root->agency?->name }} &middot;
                        Dibuat {{ $root->created_at->translatedFormat('d M Y, H:i') }}
                    </p>
                </div>
                <x-status-badge :status="$root->status" />
            </div>

            @if (! $report->isCanonical())
                <p class="mt-3 rounded-lg bg-indigo-50 px-3 py-2 text-sm text-indigo-800">
                    Anda tercatat sebagai <strong>pelapor tambahan</strong> pada laporan ini.
                </p>
            @endif

            <p class="mt-4 whitespace-pre-line text-sm text-slate-700">{{ $root->description }}</p>

            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-slate-500 uppercase">Alamat</dt>
                    <dd class="text-slate-800">{{ $root->address_text ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 uppercase">Tingkat Kerusakan</dt>
                    <dd class="text-slate-800">{{ $root->damage_level ? ucfirst($root->damage_level) : '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 uppercase">Jumlah Pelapor</dt>
                    <dd class="text-slate-800">{{ $root->reporter_count }} warga</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 uppercase">Koordinat</dt>
                    <dd class="text-slate-800">
                        {{ $root->latitude ? number_format($root->latitude, 6).', '.number_format($root->longitude, 6) : '-' }}
                    </dd>
                </div>
            </dl>
        </div>

        <div class="card p-6">
            <h2 class="text-sm font-bold text-slate-900">Progress Penanganan</h2>
            <div class="mt-4">
                <x-progress-steps :progress="$progress" />
            </div>

            @if ($root->statusHistory->isNotEmpty())
                <ul class="mt-5 space-y-2 border-t border-slate-200 pt-4 text-sm">
                    @foreach ($root->statusHistory as $history)
                        <li class="flex flex-wrap items-baseline gap-x-2 text-slate-600">
                            <span class="font-medium text-slate-800">{{ $history->status->label() }}</span>
                            <span class="text-xs text-slate-500">
                                {{ $history->changed_at->translatedFormat('d M Y, H:i') }}
                                @if ($history->changedBy) &middot; oleh {{ $history->changedBy->name }} @endif
                            </span>
                            @if ($history->note)
                                <span class="w-full text-xs text-slate-500">“{{ $history->note }}”</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="card p-6">
            <h2 class="text-sm font-bold text-slate-900">Bukti Foto</h2>

            <div class="mt-4 grid gap-6 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Sebelum</p>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        @forelse ($root->beforePhotos as $photo)
                            <a href="{{ $photo->url }}" target="_blank" rel="noopener">
                                <img src="{{ $photo->url }}" alt="Foto kerusakan"
                                     class="h-28 w-full rounded-lg border border-slate-200 object-cover">
                            </a>
                        @empty
                            <p class="col-span-2 text-sm text-slate-500">Tidak ada foto.</p>
                        @endforelse
                    </div>
                </div>

                <div>
                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Sesudah</p>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        @forelse ($root->afterPhotos as $photo)
                            <a href="{{ $photo->url }}" target="_blank" rel="noopener">
                                <img src="{{ $photo->url }}" alt="Foto hasil perbaikan"
                                     class="h-28 w-full rounded-lg border border-slate-200 object-cover">
                            </a>
                        @empty
                            <p class="col-span-2 text-sm text-slate-500">Belum ada foto perbaikan.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <aside class="space-y-6">
        @if ($sudahSelesai)
            <div class="card p-5">
                <h2 class="text-sm font-bold text-slate-900">Rating &amp; Feedback</h2>
                <p class="mt-1 text-sm text-slate-600">Seberapa puas Anda dengan penanganan laporan ini?</p>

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
    </aside>
</div>
