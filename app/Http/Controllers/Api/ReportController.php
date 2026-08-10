<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Submit laporan baru.
     *
     * POST /api/reports
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],

            'category_id' => [
                'required',
                'exists:report_categories,id'
            ],

            'agency_id' => [
                'required',
                'exists:agencies,id'
            ],

            'address_text' => [
                'nullable',
                'string',
                'max:500'
            ],

            'damage_level' => [
                'nullable',
                'string',
                'max:50'
            ],
        ]);

        $report = DB::transaction(function () use ($validated, $request) {

            $report = Report::create([
                'user_id' => $request->user()->id,
                'title' => $validated['title'],
                'description' => $validated['description'],
                'category_id' => $validated['category_id'],
                'agency_id' => $validated['agency_id'],
                'address_text' => $validated['address_text'] ?? null,
                'damage_level' => $validated['damage_level'] ?? null,
                'status' => 'baru_masuk',
                'reporter_count' => 1,
            ]);

            return $report;
        });

        return response()->json([
            'message' => 'Laporan berhasil dibuat.',
            'data' => $report,
        ], 201);
    }

    /**
     * Riwayat laporan milik user.
     *
     * GET /api/reports/me
     */
    public function myReports(Request $request)
    {
        $reports = Report::query()
            ->where('user_id', $request->user()->id)
            ->with([
                'category',
                'agency',
            ])
            ->latest()
            ->paginate(10);

        return response()->json([
            'data' => $reports,
        ]);
    }

    /**
     * Detail laporan.
     *
     * GET /api/reports/{id}
     */
    public function show(Request $request, Report $report)
    {
        if ($report->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke laporan ini.');
        }

        $report->load([
            'category',
            'agency',
            'duplicateOf',
            'duplicates',
        ]);

        return response()->json([
            'data' => $report,
        ]);
    }

    /**
     * Mencari laporan yang kemungkinan duplikat.
     *
     * GET /api/reports/{id}/duplicates
     */
    public function duplicates(Request $request, Report $report)
    {
        if ($report->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke laporan ini.');
        }

        $duplicates = Report::query()
            ->where('id', '!=', $report->id)
            ->where('category_id', $report->category_id)
            ->where('agency_id', $report->agency_id)
            ->whereNull('duplicate_of_report_id')
            ->latest()
            ->get();

        return response()->json([
            'data' => $duplicates,
        ]);
    }

    /**
     * Bergabung sebagai pelapor tambahan.
     *
     * POST /api/reports/{id}/join
     */
    public function join(Request $request, Report $report)
    {
        $user = $request->user();

        if ($report->user_id === $user->id) {
            return response()->json([
                'message' => 'Anda sudah menjadi pelapor utama laporan ini.',
            ], 422);
        }

        $alreadyJoined = Report::query()
            ->where('user_id', $user->id)
            ->where('duplicate_of_report_id', $report->id)
            ->exists();

        if ($alreadyJoined) {
            return response()->json([
                'message' => 'Anda sudah bergabung pada laporan ini.',
            ], 422);
        }

        DB::transaction(function () use ($report, $user) {

            Report::create([
                'user_id' => $user->id,
                'title' => $report->title,
                'description' => $report->description,
                'category_id' => $report->category_id,
                'agency_id' => $report->agency_id,
                'address_text' => $report->address_text,
                'damage_level' => $report->damage_level,
                'status' => $report->status,
                'sla_deadline' => $report->sla_deadline,
                'duplicate_of_report_id' => $report->id,
                'reporter_count' => 1,
            ]);

            $report->increment('reporter_count');
        });

        return response()->json([
            'message' => 'Berhasil bergabung sebagai pelapor tambahan.',
            'reporter_count' => $report->fresh()->reporter_count,
        ]);
    }
}