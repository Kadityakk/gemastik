<?php

namespace App\Http\Controllers\Api;

use App\Enums\BaliRegency;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MapController extends Controller
{
    /**
     * Data titik laporan untuk peta interaktif publik.
     *
     * Respons sengaja ramping (tanpa relasi berat & tanpa data pribadi
     * pelapor) agar peta tetap cepat untuk ribuan titik.
     *
     * GET /api/map/reports
     */
    public function reports(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:report_categories,id'],
            'agency_id' => ['nullable', 'integer', 'exists:agencies,id'],
            'status' => ['nullable', Rule::in(array_column(ReportStatus::cases(), 'value'))],

            // Filter daerah: salah satu dari sembilan kabupaten/kota Bali.
            'regency' => ['nullable', Rule::enum(BaliRegency::class)],

            // Bounding box viewport peta.
            'north' => ['nullable', 'numeric', 'between:-90,90'],
            'south' => ['nullable', 'numeric', 'between:-90,90'],
            'east' => ['nullable', 'numeric', 'between:-180,180'],
            'west' => ['nullable', 'numeric', 'between:-180,180'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:2000'],
        ]);

        $reports = Report::query()
            ->canonical()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when($validated['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($validated['agency_id'] ?? null, fn ($q, $id) => $q->where('agency_id', $id))
            ->when($validated['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($validated['regency'] ?? null, fn ($q, $regency) => $q->inRegency($regency))
            ->when(
                isset($validated['north'], $validated['south']),
                fn ($q) => $q->whereBetween('latitude', [$validated['south'], $validated['north']]),
            )
            ->when(
                isset($validated['east'], $validated['west']),
                fn ($q) => $q->whereBetween('longitude', [$validated['west'], $validated['east']]),
            )
            ->with(['category:id,name'])
            ->latest()
            ->limit($validated['limit'] ?? 1000)
            ->get([
                'id', 'title', 'category_id', 'agency_id', 'status',
                'latitude', 'longitude', 'address_text', 'regency', 'reporter_count',
                'sla_deadline', 'created_at',
            ]);

        return response()->json([
            'data' => $reports->map(fn (Report $report) => [
                'id' => $report->id,
                'title' => $report->title,
                'category' => $report->category?->name,
                'status' => $report->status->value,
                'status_label' => $report->status->label(),
                'latitude' => $report->latitude,
                'longitude' => $report->longitude,
                'address_text' => $report->address_text,
                'regency' => $report->regency?->value,
                'regency_label' => $report->regency?->label(),
                'reporter_count' => $report->reporter_count,
                'is_overdue' => $report->isOverdue(),
                'created_at' => $report->created_at?->toIso8601String(),
            ]),
        ]);
    }
}
