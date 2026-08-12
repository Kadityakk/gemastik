<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Rapor Kinerja Instansi</h1>
            <p class="text-sm text-slate-600">
                Terbuka untuk publik: ketepatan SLA, rata-rata keterlambatan, dan kepuasan pelapor.
            </p>
        </div>

        <div>
            <label class="label" for="period">Periode</label>
            <select id="period" class="input" wire:model.live="period">
                <option value="">Sepanjang waktu</option>
                @foreach ($periods as $option)
                    <option value="{{ $option }}">
                        {{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $option)->translatedFormat('F Y') }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="card overflow-x-auto p-5">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="border-b border-slate-200 text-xs tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="pb-2">Instansi</th>
                    <th class="pb-2 text-right">Laporan</th>
                    <th class="pb-2 text-right">Selesai</th>
                    <th class="pb-2 text-right">Tepat SLA</th>
                    <th class="pb-2 text-right">Rata-rata Terlambat</th>
                    <th class="pb-2 text-right">Masih Terlambat</th>
                    <th class="pb-2 text-right">Rating</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($agencies as $stat)
                    <tr>
                        <td class="py-3">
                            <p class="font-medium text-slate-800">{{ $stat['agency']['name'] }}</p>
                            <p class="text-xs text-slate-500">{{ $stat['agency']['coverage_area'] }}</p>
                        </td>
                        <td class="py-3 text-right text-slate-700">{{ $stat['total_reports'] }}</td>
                        <td class="py-3 text-right text-slate-700">{{ $stat['completed_reports'] }}</td>
                        <td class="py-3 text-right">
                            <span @class([
                                'font-semibold',
                                'text-emerald-600' => $stat['on_time_percentage'] >= 75,
                                'text-amber-600' => $stat['on_time_percentage'] < 75 && $stat['on_time_percentage'] >= 50,
                                'text-rose-600' => $stat['on_time_percentage'] < 50,
                            ])>{{ $stat['on_time_percentage'] }}%</span>
                        </td>
                        <td class="py-3 text-right text-slate-700">{{ $stat['avg_delay_days'] }} hari</td>
                        <td class="py-3 text-right text-slate-700">{{ $stat['overdue_open_reports'] }}</td>
                        <td class="py-3 text-right text-slate-700">
                            {{ $stat['avg_rating'] !== null ? number_format($stat['avg_rating'], 2).' / 5' : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-6 text-center text-slate-500">Belum ada instansi terverifikasi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card p-5">
        <h2 class="text-sm font-bold text-rose-700">Daftar Terlambat Publik</h2>
        <p class="mt-1 text-sm text-slate-600">
            Laporan yang melewati batas SLA dan belum ditutup. Tetap ditampilkan sebagai bentuk transparansi.
        </p>

        <ul class="mt-4 divide-y divide-slate-100">
            @forelse ($lateReports as $report)
                <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <div class="min-w-0">
                        <p class="truncate font-medium text-slate-800">{{ $report->title }}</p>
                        <p class="text-xs text-slate-500">
                            {{ $report->agency?->name }} &middot; {{ $report->category?->name }} &middot;
                            dilaporkan oleh {{ $report->reporter_count }} warga
                        </p>
                    </div>
                    <div class="text-right">
                        <x-status-badge :status="$report->status" />
                        <p class="mt-1 text-xs font-semibold text-rose-600">
                            Terlambat {{ (int) floor(now()->diffInDays($report->sla_deadline, absolute: true)) }} hari
                        </p>
                    </div>
                </li>
            @empty
                <li class="py-6 text-center text-sm text-emerald-700">
                    Tidak ada laporan yang melewati batas SLA.
                </li>
            @endforelse
        </ul>
    </div>
</div>
