<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\SerializesUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterAgencyRequest;
use App\Http\Requests\Auth\RegisterWargaRequest;
use App\Services\AuthService;
use App\Services\RegistrationService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    use SerializesUser;

    /**
     * Daftar akun warga.
     *
     * POST /api/auth/register
     */
    public function register(RegisterWargaRequest $request, RegistrationService $registration)
    {
        $user = $registration->registerWarga($request->validated());

        return response()->json([
            'message' => 'Pendaftaran berhasil.',
            'data' => [
                'user' => $this->userPayload($user->fresh()),
                'token' => $user->createToken($request->input('device_name', 'web'))->plainTextToken,
            ],
        ], 201);
    }

    /**
     * Daftar akun instansi. Akun dibuat dengan status menunggu verifikasi dan
     * belum bisa dipakai login sampai disetujui superadmin platform.
     *
     * POST /api/auth/register/agency
     */
    public function registerAgency(RegisterAgencyRequest $request, RegistrationService $registration)
    {
        $validated = $request->validated();

        $agency = $registration->registerAgency(
            $validated,
            $request->file('legal_document')->store('legal-documents', 'public'),
            $validated['category_ids'],
        );

        return response()->json([
            'message' => 'Pendaftaran instansi diterima. Akun akan aktif setelah diverifikasi superadmin platform.',
            'data' => [
                'agency' => $agency->only(['id', 'name', 'verification_status']),
                'requested_categories' => $validated['category_ids'],
            ],
        ], 201);
    }

    /**
     * Masuk dengan username atau email — berlaku untuk semua role.
     *
     * POST /api/auth/login
     */
    public function login(LoginRequest $request, AuthService $auth)
    {
        $user = $auth->verifyCredentials(
            $request->string('login')->value(),
            $request->string('password')->value(),
        );

        if ($message = $auth->agencyBlockMessage($user)) {
            abort(403, $message);
        }

        return response()->json([
            'message' => 'Berhasil masuk.',
            'data' => [
                'user' => $this->userPayload($user),
                'token' => $user->createToken($request->input('device_name', 'web'))->plainTextToken,
            ],
        ]);
    }

    /**
     * POST /api/auth/logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Berhasil keluar.',
        ]);
    }

    /**
     * GET /api/auth/me
     */
    public function me(Request $request)
    {
        return response()->json([
            'data' => $this->userPayload($request->user()->load('agency')),
        ]);
    }
}
