<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\StoreReportRequest;
use App\Models\Report;
use App\Services\DuplicateDetectionService;
use App\Services\ReportStatusService;
use App\Services\ReportSubmissionService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        protected ReportSubmissionService $submissions,
        protected ReportStatusService $statuses,
        protected DuplicateDetectionService $duplicates,
    ) {}

    /**
     * Submit laporan baru (halaman "Buat Laporan").
     *
     * POST /api/reports
     */
    public function store(StoreReportRequest $request)
    {
        $report = $this->submissions->submit(
            $request->user(),
            $request->validated(),
            $request->file('photos', []),
        );

        return response()->json([
            'message' => 'Laporan berhasil dibuat.',
            'data' => $report->load(['category', 'agency', 'photos']),

            // Laporan serupa di sekitar lokasi — frontend bisa menawarkan
            // "gabung sebagai pelapor tambahan" alih-alih laporan terpisah.
            'similar_reports' => $this->duplicates->nearbyOf($report),
        ], 201);
    }

    /**
     * Cek laporan serupa sebelum warga menekan submit.
     *
     * GET /api/reports/nearby
     */
    public function nearby(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:report_categories,id'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'integer', 'min:10', 'max:5000'],
        ]);

        return response()->json([
            'data' => $this->duplicates->nearby(
                $validated['category_id'],
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                radiusMeters: $validated['radius'] ?? null,
            ),
        ]);
    }

    /**
     * Riwayat laporan milik user (halaman "Pemantauan").
     *
     * GET /api/reports/me
     */
    public function myReports(Request $request)
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string'],
        ]);

        $reports = Report::query()
            ->where('user_id', $request->user()->id)
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->with(['category:id,name', 'agency:id,name', 'beforePhotos', 'duplicateOf:id,title'])
            ->latest()
            ->paginate(10);

        $reports->getCollection()->transform(function (Report $report) {
            $report->status_label = $report->status->label();
            $report->is_overdue = $report->isOverdue();
            $report->is_joined_report = ! $report->isCanonical();

            return $report;
        });

        return response()->json([
            'data' => $reports,
        ]);
    }

    /**
     * Detail laporan + progress history.
     *
     * GET /api/reports/{report}
     */
    public function show(Request $request, Report $report)
    {
        $this->authorize('view', $report);

        $report->load([
            'category', 'agency:id,name,coverage_area', 'user:id,name,username,phone',
            'photos', 'statusHistory.changedBy:id,name', 'rating',
            'latestAssignment.petugas:id,name,phone',
            'duplicateOf:id,title,status',
        ]);

        return response()->json([
            'data' => $report,
            'progress' => $this->statuses->progress($report),
        ]);
    }

    /**
     * Laporan serupa di sekitar sebuah laporan.
     *
     * GET /api/reports/{report}/duplicates
     */
    public function duplicates(Request $request, Report $report)
    {
        $this->authorize('view', $report);

        return response()->json([
            'data' => $this->duplicates->nearbyOf($report),
        ]);
    }

    /**
     * Bergabung sebagai pelapor tambahan pada laporan yang sudah ada.
     *
     * POST /api/reports/{report}/join
     */
    public function join(Request $request, Report $report)
    {
        $user = $request->user();
        $root = $report->isCanonical() ? $report : $report->duplicateOf;

        $this->authorize('join', $root);

        $result = $this->submissions->join($user, $root);

        return response()->json([
            'message' => 'Berhasil bergabung sebagai pelapor tambahan.',
            'reporter_count' => $result['report']->reporter_count,
            'volume_alert_sent' => $result['volume_alert_sent'],
        ]);
    }

    /**
     * Beri rating & feedback setelah laporan selesai.
     *
     * POST /api/reports/{report}/rating
     */
    public function rate(Request $request, Report $report)
    {
        $root = $report->isCanonical() ? $report : $report->duplicateOf;

        $this->authorize('rate', $root);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'feedback_text' => ['nullable', 'string', 'max:1000'],
        ]);

        $rating = $root->rating()->updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated,
        );

        return response()->json([
            'message' => 'Terima kasih atas penilaian Anda.',
            'data' => $rating,
        ], 201);
    }
}
