<?php

namespace App\Http\Controllers\Api\Agency;

use App\Enums\PhotoType;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\User;
use App\Services\AgencyInboxService;
use App\Services\ReportPhotoService;
use App\Services\ReportStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReportManagementController extends Controller
{
    public function __construct(
        protected ReportStatusService $statuses,
        protected ReportPhotoService $photos,
        protected AgencyInboxService $inbox,
    ) {}

    /**
     * Daftar laporan masuk untuk instansi yang sedang login, lengkap dengan
     * statistik ringkas di bagian atas dashboard.
     *
     * GET /api/agency/reports
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(array_column(ReportStatus::cases(), 'value'))],
            'category_id' => ['nullable', 'integer', 'exists:report_categories,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'area' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', 'in:terbaru,terlama,terbanyak_pelapor,sla_terdekat'],
        ]);

        $agencyId = $request->user()->agency_id;

        $reports = $this->inbox->query($agencyId, $validated)
            ->with(['category:id,name,duplicate_alert_threshold', 'user:id,name,phone', 'beforePhotos', 'latestAssignment.petugas:id,name'])
            ->paginate(15)
            ->withQueryString();

        // Penanda visual "Banyak Laporan Serupa" di daftar laporan masuk.
        $reports->getCollection()->transform(fn (Report $report) => $this->inbox->markHighVolume($report));

        return response()->json([
            'data' => $reports,
            'stats' => $this->inbox->stats($agencyId),
        ]);
    }

    /**
     * Terima laporan: Baru Masuk → Diverifikasi.
     *
     * PATCH /api/agency/reports/{report}/accept
     */
    public function accept(Request $request, Report $report)
    {
        $this->authorize('manage', $report);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $report = $this->statuses->transition(
            $report,
            ReportStatus::Diverifikasi,
            $request->user(),
            $validated['note'] ?? null,
        );

        return response()->json([
            'message' => 'Laporan diterima dan masuk tahap verifikasi.',
            'data' => $report,
        ]);
    }

    /**
     * Tolak laporan disertai alasan yang tersimpan & dapat diaudit.
     *
     * PATCH /api/agency/reports/{report}/reject
     */
    public function reject(Request $request, Report $report)
    {
        $this->authorize('manage', $report);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $report = $this->statuses->transition(
            $report,
            ReportStatus::Ditolak,
            $request->user(),
            $validated['rejection_reason'],
            ['rejection_reason' => $validated['rejection_reason']],
        );

        return response()->json([
            'message' => 'Laporan ditolak.',
            'data' => $report,
        ]);
    }

    /**
     * Update tahap progress laporan. Saat ditandai selesai, foto "sesudah"
     * wajib ada sebagai bukti perbaikan.
     *
     * PATCH /api/agency/reports/{report}/status
     */
    public function updateStatus(Request $request, Report $report)
    {
        $this->authorize('manage', $report);

        $maxPhotos = config('baiki.photos.max_per_report');
        $maxSize = config('baiki.photos.max_size_kb');

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                ReportStatus::DalamPengerjaan->value,
                ReportStatus::Selesai->value,
            ])],
            'note' => ['nullable', 'string', 'max:500'],
            'photos' => ['nullable', 'array', "max:{$maxPhotos}"],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', "max:{$maxSize}"],
        ]);

        $target = ReportStatus::from($validated['status']);
        $root = $report->isCanonical() ? $report : $report->duplicateOf;
        $uploaded = $request->file('photos', []);

        if ($target === ReportStatus::Selesai && $uploaded === [] && $root->afterPhotos()->doesntExist()) {
            return response()->json([
                'message' => 'Foto "sesudah" perbaikan wajib diunggah sebelum laporan ditandai selesai.',
            ], 422);
        }

        if ($uploaded !== []) {
            $this->photos->store($root, $uploaded, PhotoType::After, $request->user());
        }

        $report = $this->statuses->transition(
            $report,
            $target,
            $request->user(),
            $validated['note'] ?? null,
        );

        return response()->json([
            'message' => 'Status laporan diperbarui.',
            'data' => $report->load('afterPhotos'),
        ]);
    }

    /**
     * Assign laporan ke petugas lapangan.
     *
     * PATCH /api/agency/reports/{report}/assign
     */
    public function assign(Request $request, Report $report)
    {
        $this->authorize('assign', $report);

        $validated = $request->validate([
            'petugas_id' => ['required', 'integer', 'exists:users,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $petugas = User::findOrFail($validated['petugas_id']);

        if (! $petugas->belongsToAgency($report->agency_id)) {
            return response()->json([
                'message' => 'Petugas tersebut bukan bagian dari instansi ini.',
            ], 422);
        }

        $assignment = DB::transaction(fn () => ReportAssignment::create([
            'report_id' => $report->id,
            'petugas_id' => $petugas->id,
            'assigned_by' => $request->user()->id,
            'assigned_at' => now(),
        ]));

        return response()->json([
            'message' => "Laporan ditugaskan kepada {$petugas->name}.",
            'data' => $assignment->load('petugas:id,name,phone'),
        ], 201);
    }
}
