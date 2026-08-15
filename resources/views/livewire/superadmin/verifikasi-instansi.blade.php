<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-foreground">Verifikasi Pendaftaran Instansi</h1>
            <p class="text-sm text-muted-foreground">
                Periksa dokumen legalitas sebelum menyetujui. Instansi yang disetujui berwenang menerima dan
                menolak laporan warga.
            </p>
        </div>

        <div>
            <label class="label" for="status">Status</label>
            <select id="status" class="input" wire:model.live="status">
                <option value="pending">Menunggu Verifikasi ({{ $pendingCount }})</option>
                <option value="approved">Sudah Aktif</option>
                <option value="rejected">Ditolak</option>
            </select>
        </div>
    </div>

    @forelse ($agencies as $agency)
        <div class="card p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-info text-info-foreground ring-2 ring-info/30" aria-hidden="true">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="font-bold text-foreground">{{ $agency->name }}</h2>
                        <p class="text-sm text-muted-foreground">
                            {{ $agency->agency_type }} &middot; {{ $agency->regency?->label() ?? $agency->coverage_area }}
                        </p>
                    </div>
                </div>
                <span class="rounded-full bg-muted px-2.5 py-0.5 text-xs font-semibold text-foreground ring-1 ring-border">
                    {{ $agency->verification_status->label() }}
                </span>
            </div>

            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-muted-foreground uppercase">Penanggung Jawab</dt>
                    <dd class="text-foreground">{{ $agency->pic_name }} ({{ $agency->pic_position }})</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted-foreground uppercase">Kontak Resmi</dt>
                    <dd class="text-foreground">{{ $agency->official_email }} &middot; {{ $agency->official_phone }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted-foreground uppercase">Alamat Kantor</dt>
                    <dd class="text-foreground">{{ $agency->address }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted-foreground uppercase">Kategori Ditangani</dt>
                    <dd class="text-foreground">{{ $agency->handledCategories->pluck('name')->join(', ') ?: '-' }}</dd>
                </div>
            </dl>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                @if ($agency->legal_document_path)
                    <a href="{{ Storage::disk('public')->url($agency->legal_document_path) }}" target="_blank"
                       rel="noopener" class="btn-secondary">
                        Lihat Dokumen Legalitas
                    </a>
                @else
                    <span class="text-sm text-destructive">Dokumen legalitas tidak tersedia.</span>
                @endif
            </div>

            @if ($agency->verification_status === \App\Enums\VerificationStatus::Pending)
                <div class="mt-4 grid gap-3 border-t border-border pt-4 sm:grid-cols-2">
                    <div>
                        <button type="button" class="btn-success w-full" wire:click="setujui({{ $agency->id }})">
                            Setujui Pendaftaran
                        </button>
                    </div>

                    <div>
                        <input type="text" class="input" placeholder="Alasan penolakan"
                               wire:model="rejectionReasons.{{ $agency->id }}">
                        @error('rejectionReasons.'.$agency->id) <p class="error">{{ $message }}</p> @enderror
                        <button type="button" class="btn-danger mt-2 w-full" wire:click="tolak({{ $agency->id }})">
                            Tolak Pendaftaran
                        </button>
                    </div>
                </div>
            @elseif ($agency->rejection_reason)
                <p class="mt-4 rounded-lg bg-destructive-soft px-3 py-2 text-sm text-destructive">
                    Alasan penolakan: {{ $agency->rejection_reason }}
                </p>
            @endif
        </div>
    @empty
        <div class="card p-10 text-center">
            <p class="font-semibold text-foreground">Tidak ada pendaftaran pada status ini</p>
        </div>
    @endforelse
</div>
