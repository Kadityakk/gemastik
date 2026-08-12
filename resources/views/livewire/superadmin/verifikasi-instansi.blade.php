<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Verifikasi Pendaftaran Instansi</h1>
            <p class="text-sm text-slate-600">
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
                <div>
                    <h2 class="font-bold text-slate-900">{{ $agency->name }}</h2>
                    <p class="text-sm text-slate-500">
                        {{ $agency->agency_type }} &middot; {{ $agency->coverage_area }}
                    </p>
                </div>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">
                    {{ $agency->verification_status->label() }}
                </span>
            </div>

            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-slate-500 uppercase">Penanggung Jawab</dt>
                    <dd class="text-slate-800">{{ $agency->pic_name }} ({{ $agency->pic_position }})</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 uppercase">Kontak Resmi</dt>
                    <dd class="text-slate-800">{{ $agency->official_email }} &middot; {{ $agency->official_phone }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 uppercase">Alamat Kantor</dt>
                    <dd class="text-slate-800">{{ $agency->address }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 uppercase">Kategori Ditangani</dt>
                    <dd class="text-slate-800">{{ $agency->handledCategories->pluck('name')->join(', ') ?: '-' }}</dd>
                </div>
            </dl>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                @if ($agency->legal_document_path)
                    <a href="{{ Storage::disk('public')->url($agency->legal_document_path) }}" target="_blank"
                       rel="noopener" class="btn-secondary">
                        Lihat Dokumen Legalitas
                    </a>
                @else
                    <span class="text-sm text-rose-600">Dokumen legalitas tidak tersedia.</span>
                @endif
            </div>

            @if ($agency->verification_status === \App\Enums\VerificationStatus::Pending)
                <div class="mt-4 grid gap-3 border-t border-slate-200 pt-4 sm:grid-cols-2">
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
                <p class="mt-4 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">
                    Alasan penolakan: {{ $agency->rejection_reason }}
                </p>
            @endif
        </div>
    @empty
        <div class="card p-10 text-center">
            <p class="font-semibold text-slate-900">Tidak ada pendaftaran pada status ini</p>
        </div>
    @endforelse
</div>
