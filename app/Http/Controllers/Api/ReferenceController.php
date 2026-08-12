<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\ReportCategory;

class ReferenceController extends Controller
{
    /**
     * Kategori laporan beserta instansi tujuan default-nya — dipakai form
     * "Buat Laporan" untuk auto-suggest instansi saat kategori dipilih.
     *
     * GET /api/report-categories
     */
    public function categories()
    {
        $categories = ReportCategory::query()
            ->with('agency:id,name,coverage_area')
            ->orderBy('name')
            ->get(['id', 'name', 'default_sla_days', 'default_agency_id', 'duplicate_alert_threshold']);

        return response()->json([
            'data' => $categories,
        ]);
    }

    /**
     * Instansi terverifikasi untuk dropdown "Instansi Tujuan".
     *
     * GET /api/agencies
     */
    public function agencies()
    {
        $agencies = Agency::query()
            ->where('verification_status', 'approved')
            ->orderBy('name')
            ->get(['id', 'name', 'agency_type', 'coverage_area']);

        return response()->json([
            'data' => $agencies,
        ]);
    }
}
