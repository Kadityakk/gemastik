@php
    use App\Enums\ReportStatus;

    $status = $report->status;
@endphp

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <div class="card p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-foreground">{{ $report->title }}</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ $report->category?->name }} &middot;
                        {{ $report->created_at->translatedFormat('d M Y, H:i') }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-status-badge :status="$status" />
                    @if ($report->reporter_count >= ($report->category?->duplicate_alert_threshold ?? PHP_INT_MAX))
                        <span class="rounded-full bg-destructive px-2 py-0.5 text-xs font-bold text-primary-foreground">
                            Dilaporkan oleh {{ $report->reporter_count }} warga
                        </span>
                    @endif
                </div>
            </div>

            <p class="mt-4 whitespace-pre-line text-sm text-foreground">{{ $report->description }}</p>

            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-muted-foreground uppercase">Pelapor</dt>
                    <dd class="mt-1 flex items-center gap-2 text-foreground">
                        <x-user-avatar :user="$report->user" size="sm" />
                        <span>{{ $report->user?->name }} ({{ $report->user?->phone ?: 'tanpa nomor' }})</span>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted-foreground uppercase">Daerah</dt>
                    <dd class="text-foreground">{{ $report->regency?->label() ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted-foreground uppercase">Alamat</dt>
                    <dd class="text-foreground">{{ $report->address_text ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted-foreground uppercase">Tingkat Kerusakan</dt>
                    <dd class="text-foreground">{{ $report->damage_level ? ucfirst($report->damage_level) : '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted-foreground uppercase">Batas SLA</dt>
                    <dd @class(['text-foreground', 'font-semibold text-destructive' => $report->isOverdue()])>
                        {{ $report->sla_deadline?->translatedFormat('d M Y') ?: '-' }}
                    </dd>
                </div>
            </dl>

            @if ($report->latitude && $report->longitude)
                <div class="mt-4" wire:ignore
                     x-data
                     x-init="createReportMap($refs.map, @js([[
                         'title' => $report->title,
                         'category' => $report->category?->name,
                         'status_label' => $status->label(),
                         'address_text' => $report->address_text,
                         'reporter_count' => $report->reporter_count,
                         'latitude' => $report->latitude,
                         'longitude' => $report->longitude,
                     ]]))">
                    <div x-ref="map" class="map-canvas"></div>
                </div>
            @endif
        </div>

        <div class="card p-6">
            <h2 class="text-sm font-bold text-foreground">Progress Penanganan</h2>
            <div class="mt-4">
                <x-progress-steps :progress="$progress" />
            </div>

            @if ($report->escalationLogs->isNotEmpty())
                <div class="mt-5 space-y-2 border-t border-border pt-4">
                    <p class="text-xs font-semibold tracking-wide text-destructive uppercase">Riwayat Eskalasi</p>
                    @foreach ($report->escalationLogs as $log)
                        <p class="text-sm text-muted-foreground">
                            <span class="font-medium text-foreground">{{ strtoupper($log->type->value) }}</span>:
                            {{ $log->reason }}
                            <span class="text-xs text-muted-foreground">({{ $log->escalated_at->translatedFormat('d M Y, H:i') }})</span>
                        </p>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card p-6">
            <h2 class="text-sm font-bold text-foreground">Foto Sebelum &amp; Sesudah</h2>

            <div class="mt-4 grid gap-6 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Sebelum</p>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        @forelse ($report->beforePhotos as $photo)
                            <a href="{{ $photo->url }}" target="_blank" rel="noopener">
                                <img src="{{ $photo->url }}" alt="Foto kerusakan"
                                     class="h-28 w-full rounded-lg border border-border object-cover">
                            </a>
                        @empty
                            <p class="col-span-2 text-sm text-muted-foreground">Tidak ada foto.</p>
                        @endforelse
                    </div>
                </div>

                <div>
                    <p class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Sesudah</p>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        @forelse ($report->afterPhotos as $photo)
                            <a href="{{ $photo->url }}" target="_blank" rel="noopener">
                                <img src="{{ $photo->url }}" alt="Foto perbaikan"
                                     class="h-28 w-full rounded-lg border border-border object-cover">
                            </a>
                        @empty
                            <p class="col-span-2 text-sm text-muted-foreground">Belum ada foto perbaikan.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <aside class="space-y-6">
        <div class="card p-5">
            <h2 class="text-sm font-bold text-foreground">Tindak Lanjut</h2>

            @if ($status->isFinal())
                <p class="mt-2 rounded-lg bg-muted px-3 py-2 text-sm text-muted-foreground">
                    Laporan sudah berstatus final ({{ $status->label() }}). Tidak ada tindakan lanjutan.
                </p>
            @else
                <div class="mt-3 space-y-4">
                    <div>
                        <label class="label" for="note">Catatan (opsional)</label>
                        <textarea id="note" rows="2" class="input" wire:model="note"
                                  placeholder="Catatan internal atau keterangan untuk pelapor"></textarea>
                    </div>

                    @if ($status === ReportStatus::BaruMasuk)
                        <button type="button" class="btn-primary w-full" wire:click="terima">Terima Laporan</button>

                        <div class="border-t border-border pt-3">
                            <label class="label" for="rejection_reason">Alasan Penolakan</label>
                            <textarea id="rejection_reason" rows="2" class="input" wire:model="rejection_reason"
                                      placeholder="mis. bukan kewenangan instansi kami"></textarea>
                            @error('rejection_reason') <p class="error">{{ $message }}</p> @enderror
                            <button type="button" class="btn-danger mt-2 w-full" wire:click="tolak">Tolak Laporan</button>
                        </div>
                    @endif

                    @if ($status === ReportStatus::Diverifikasi)
                        <button type="button" class="btn-primary w-full" wire:click="mulaiPengerjaan">
                            Mulai Pengerjaan
                        </button>
                    @endif

                    @if ($status === ReportStatus::DalamPengerjaan)
                        <div>
                            <label class="label" for="afterPhotos">Foto "Sesudah" Perbaikan</label>
                            <input id="afterPhotos" type="file" class="input" wire:model="afterPhotos" multiple accept="image/*">
                            <div wire:loading wire:target="afterPhotos" class="mt-1 text-xs text-primary">Mengunggah…</div>
                            @error('afterPhotos') <p class="error">{{ $message }}</p> @enderror
                            @error('afterPhotos.*') <p class="error">{{ $message }}</p> @enderror
                        </div>

                        <button type="button" class="btn-success w-full" wire:click="selesaikan">
                            Tandai Selesai
                        </button>
                    @endif
                </div>
            @endif
        </div>

        @if ($bisaAssign)
            <div class="card p-5">
                <h2 class="text-sm font-bold text-foreground">Petugas Lapangan</h2>

                @if ($report->latestAssignment)
                    <p class="mt-2 text-sm text-muted-foreground">
                        Saat ini ditugaskan kepada
                        <span class="font-semibold text-foreground">{{ $report->latestAssignment->petugas?->name }}</span>
                        ({{ $report->latestAssignment->assigned_at->translatedFormat('d M Y') }}).
                    </p>
                @endif

                <form wire:submit="tugaskan" class="mt-3 space-y-2">
                    <select class="input" wire:model="petugas_id">
                        <option value="">Pilih petugas</option>
                        @foreach ($petugasList as $petugas)
                            <option value="{{ $petugas->id }}">{{ $petugas->name }}</option>
                        @endforeach
                    </select>
                    @error('petugas_id') <p class="error">{{ $message }}</p> @enderror

                    @if ($petugasList->isEmpty())
                        <p class="text-xs text-muted-foreground">
                            Belum ada akun petugas. Tambahkan lewat menu <a href="{{ route('instansi.petugas') }}"
                            class="font-semibold text-primary" wire:navigate>Petugas</a>.
                        </p>
                    @endif

                    <button type="submit" class="btn-secondary w-full">Tugaskan</button>
                </form>
            </div>
        @endif

        <livewire:chat-laporan :report="$report" :key="'chat-'.$report->id" />
    </aside>
</div>
