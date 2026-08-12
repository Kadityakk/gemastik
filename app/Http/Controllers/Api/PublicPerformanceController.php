<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\Report;
use App\Services\PerformanceService;
use Illuminate\Http\Request;

class PublicPerformanceController extends Controller
{
    public function __construct(protected PerformanceService $performance) {}

    /**
     * Rapor kinerja sebuah instansi — dapat diakses publik sebagai bentuk
     * tekanan akuntabilitas yang sehat.
     *
     * GET /api/agencies/{agency}/performance
     */
    public function show(Request $request, Agency $agency)
    {
        $validated = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
        ]);

        abort_unless($agency->isApproved(), 404);

        return response()->json([
            'data' => $this->performance->forAgency($agency, $validated['period'] ?? null),
        ]);
    }

    /**
     * Peringkat kinerja seluruh instansi terverifikasi.
     *
     * GET /api/agencies/performance
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
        ]);

        $data = Agency::query()
            ->where('verification_status', 'approved')
            ->orderBy('name')
            ->get()
            ->map(fn (Agency $agency) => $this->performance->forAgency($agency, $validated['period'] ?? null))
            ->sortByDesc('on_time_percentage')
            ->values();

        return response()->json([
            'data' => $data,
        ]);
    }

    /**
     * Daftar Terlambat Publik — laporan yang melewati batas SLA dan belum
     * ditutup, tetap ditampilkan meski instansi tidak responsif.
     *
     * GET /api/public/late-reports
     */
    public function lateReports(Request $request)
    {
        $validated = $request->validate([
            'agency_id' => ['nullable', 'integer', 'exists:agencies,id'],
        ]);

        $reports = Report::query()
            ->canonical()
            ->open()
            ->whereNotNull('sla_deadline')
            ->where('sla_deadline', '<', now())
            ->when($validated['agency_id'] ?? null, fn ($q, $id) => $q->where('agency_id', $id))
            ->with(['agency:id,name', 'category:id,name'])
            ->orderBy('sla_deadline')
            ->paginate(20);

        $reports->getCollection()->transform(fn (Report $report) => [
            'id' => $report->id,
            'title' => $report->title,
            'agency' => $report->agency?->name,
            'category' => $report->category?->name,
            'status' => $report->status->value,
            'status_label' => $report->status->label(),
            'address_text' => $report->address_text,
            'reporter_count' => $report->reporter_count,
            'sla_deadline' => $report->sla_deadline?->toIso8601String(),
            'days_late' => (int) floor(now()->diffInDays($report->sla_deadline, absolute: true)),
            'created_at' => $report->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'data' => $reports,
        ]);
    }
}
