<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\ReportCategory;
use App\Notifications\AgencyVerificationDecided;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class AgencyVerificationController extends Controller
{
    /**
     * Daftar pendaftaran instansi untuk ditinjau superadmin.
     *
     * GET /api/admin/agencies?status=pending
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:pending,approved,rejected'],
        ]);

        $agencies = Agency::query()
            ->where('verification_status', $validated['status'] ?? VerificationStatus::Pending->value)
            ->with(['handledCategories:id,name', 'users:id,agency_id,name,username,email'])
            ->latest()
            ->paginate(15);

        return response()->json([
            'data' => $agencies,
        ]);
    }

    /**
     * Setujui atau tolak pendaftaran instansi setelah dokumen legalitas
     * diperiksa manual.
     *
     * PATCH /api/admin/agencies/{agency}/verify
     */
    public function verify(Request $request, Agency $agency)
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'rejection_reason' => ['required_if:decision,rejected', 'nullable', 'string', 'max:500'],
        ], [
            'rejection_reason.required_if' => 'Alasan penolakan wajib diisi.',
        ]);

        if ($agency->verification_status !== VerificationStatus::Pending) {
            return response()->json([
                'message' => 'Pendaftaran instansi ini sudah pernah diverifikasi.',
            ], 422);
        }

        $decision = VerificationStatus::from($validated['decision']);

        DB::transaction(function () use ($agency, $decision, $validated, $request) {
            $agency->update([
                'verification_status' => $decision,
                'rejection_reason' => $decision === VerificationStatus::Rejected
                    ? $validated['rejection_reason']
                    : null,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            if ($decision === VerificationStatus::Approved) {
                $this->routeCategoriesTo($agency);
            }
        });

        Notification::send($agency->users, new AgencyVerificationDecided($agency->fresh()));

        return response()->json([
            'message' => $decision === VerificationStatus::Approved
                ? 'Pendaftaran instansi disetujui.'
                : 'Pendaftaran instansi ditolak.',
            'data' => $agency->fresh(['handledCategories:id,name']),
        ]);
    }

    /**
     * Jadikan instansi ini tujuan default untuk kategori yang ditanganinya —
     * hanya untuk kategori yang belum punya instansi tujuan, agar persetujuan
     * instansi baru tidak membajak routing yang sudah berjalan.
     */
    protected function routeCategoriesTo(Agency $agency): void
    {
        $categoryIds = $agency->handledCategories()->pluck('report_categories.id');

        ReportCategory::query()
            ->whereIn('id', $categoryIds)
            ->whereNull('default_agency_id')
            ->update(['default_agency_id' => $agency->id]);
    }
}
