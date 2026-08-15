@props(['progress'])

{{-- Progress bar bertahap: Diterima → Diverifikasi → Dalam Pengerjaan → Selesai --}}
<div>
    @if ($progress['is_rejected'])
        <div class="rounded-lg border border-destructive/30 bg-destructive-soft p-4">
            <p class="text-sm font-semibold text-destructive">Laporan Ditolak</p>
            <p class="mt-1 text-sm text-destructive">{{ $progress['rejection_reason'] ?: 'Tanpa keterangan.' }}</p>
        </div>
    @else
        <ol class="flex flex-col gap-3 sm:flex-row sm:items-start sm:gap-0">
            @foreach ($progress['steps'] as $index => $step)
                <li class="flex flex-1 items-start gap-3 sm:flex-col sm:items-center sm:text-center">
                    <div class="flex items-center gap-3 sm:w-full sm:flex-col">
                        <span @class([
                            'flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-bold ring-2',
                            'bg-success text-primary-foreground ring-success' => $step['reached'],
                            'bg-card text-muted-foreground ring-border' => ! $step['reached'],
                        ])>
                            {{ $step['step'] }}
                        </span>

                        @if (! $loop->last)
                            <span @class([
                                'hidden h-1 w-full rounded sm:block',
                                'bg-success' => $progress['steps'][$index + 1]['reached'],
                                'bg-border' => ! $progress['steps'][$index + 1]['reached'],
                            ])></span>
                        @endif
                    </div>

                    <div class="sm:mt-2">
                        <p @class([
                            'text-sm font-semibold',
                            'text-foreground' => $step['reached'],
                            'text-muted-foreground' => ! $step['reached'],
                        ])>{{ $step['label'] }}</p>

                        @if ($step['reached_at'])
                            <p class="text-xs text-muted-foreground">
                                {{ \Illuminate\Support\Carbon::parse($step['reached_at'])->translatedFormat('d M Y, H:i') }}
                            </p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    @endif

    @if ($progress['sla_deadline'])
        <p @class([
            'mt-4 text-sm',
            'text-destructive font-semibold' => $progress['is_overdue'],
            'text-muted-foreground' => ! $progress['is_overdue'],
        ])>
            Estimasi penyelesaian sesuai SLA:
            {{ \Illuminate\Support\Carbon::parse($progress['sla_deadline'])->translatedFormat('d M Y') }}
            @if ($progress['is_overdue'])
                (melewati batas SLA)
            @endif
        </p>
    @endif
</div>
