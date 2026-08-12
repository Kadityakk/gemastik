<?php

namespace App\Http\Controllers\Api\Agency;

use App\Enums\UserRole;
use App\Http\Controllers\Concerns\SerializesUser;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    use SerializesUser;

    /**
     * Daftar petugas lapangan di bawah instansi.
     *
     * GET /api/agency/staff
     */
    public function index(Request $request)
    {
        $staff = User::query()
            ->where('agency_id', $request->user()->agency_id)
            ->with(['roles:id,name', 'agency:id,name,coverage_area,verification_status'])
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $staff->map(fn (User $user) => $this->userPayload($user)),
        ]);
    }

    /**
     * Tambah akun petugas lapangan — hanya bisa dilakukan admin instansi
     * setelah instansinya disetujui superadmin.
     *
     * POST /api/agency/staff
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $petugas = DB::transaction(function () use ($validated, $request) {
            $petugas = User::create([
                ...$validated,
                'agency_id' => $request->user()->agency_id,
            ]);

            $petugas->assignRole(UserRole::Petugas->value);

            return $petugas;
        });

        return response()->json([
            'message' => 'Akun petugas berhasil dibuat.',
            'data' => $this->userPayload($petugas->fresh('agency')),
        ], 201);
    }
}
