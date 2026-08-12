<?php

namespace App\Services;

use App\Enums\VerificationStatus;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Cari akun berdasarkan username atau email lalu cocokkan passwordnya.
     * Dipakai bersama oleh API (token Sanctum) dan halaman web (session).
     *
     * @throws ValidationException
     */
    public function verifyCredentials(string $login, string $password): User
    {
        $user = User::query()
            ->with('agency')
            ->where('username', $login)
            ->orWhere('email', $login)
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'login' => 'Username/email atau password salah.',
            ]);
        }

        return $user;
    }

    /**
     * Alasan akun instansi belum boleh masuk, atau null bila sudah boleh.
     *
     * Akun instansi punya kewenangan menerima/menolak laporan warga, jadi
     * baru aktif setelah dokumen legalitasnya diverifikasi superadmin.
     */
    public function agencyBlockMessage(User $user): ?string
    {
        $agency = $user->agency;

        if ($agency === null || $agency->isApproved()) {
            return null;
        }

        return $agency->verification_status === VerificationStatus::Rejected
            ? "Pendaftaran instansi Anda ditolak: {$agency->rejection_reason}"
            : 'Akun instansi Anda masih menunggu verifikasi superadmin platform.';
    }
}
