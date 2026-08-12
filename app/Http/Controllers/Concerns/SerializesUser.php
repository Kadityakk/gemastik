<?php

namespace App\Http\Controllers\Concerns;

use App\Models\User;

trait SerializesUser
{
    /**
     * Bentuk standar data user di seluruh respons API, termasuk role dan
     * dashboard tujuan yang dipakai frontend untuk redirect setelah login.
     *
     * @return array<string, mixed>
     */
    protected function userPayload(User $user): array
    {
        $role = $user->role();

        return array_merge(
            $user->only(['id', 'name', 'username', 'email', 'gender', 'origin_city', 'phone', 'agency_id']),
            [
                'role' => $role?->value,
                'role_label' => $role?->label(),
                'dashboard' => $role?->dashboard(),
                'agency' => $user->agency?->only([
                    'id', 'name', 'coverage_area', 'verification_status',
                ]),
            ],
        );
    }
}
