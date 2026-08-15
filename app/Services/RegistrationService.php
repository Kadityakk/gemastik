<?php

namespace App\Services;

use App\Enums\BaliRegency;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Agency;
use App\Models\ReportCategory;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    /**
     * Daftarkan akun warga.
     *
     * @param  array<string, mixed>  $data
     */
    public function registerWarga(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'gender' => $data['gender'],
                'phone' => $data['phone'],
            ]);

            $user->assignRole(UserRole::Warga->value);

            return $user;
        });
    }

    /**
     * Daftarkan instansi beserta akun PIC-nya.
     *
     * Instansi dibuat berstatus `pending`: PIC sudah punya akun tetapi belum
     * bisa masuk sampai dokumen legalitasnya diverifikasi superadmin.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, int>  $categoryIds
     */
    public function registerAgency(array $data, string $documentPath, array $categoryIds): Agency
    {
        $categories = ReportCategory::whereIn('id', $categoryIds)->get();

        return DB::transaction(function () use ($data, $documentPath, $categories) {
            $regency = BaliRegency::from($data['regency']);

            $agency = Agency::create([
                'name' => $data['name'],
                'agency_type' => $data['agency_type'],
                'category_handled' => $categories->pluck('name')->implode(', '),
                'regency' => $regency,

                // coverage_area tetap disimpan sebagai teks tampilan; regency
                // adalah nilai yang dipakai mesin untuk auto-routing.
                'coverage_area' => $regency->label(),
                'address' => $data['address'],
                'pic_name' => $data['pic_name'],
                'pic_position' => $data['pic_position'],
                'official_email' => $data['official_email'],
                'official_phone' => $data['official_phone'],
                'legal_document_path' => $documentPath,
                'verification_status' => VerificationStatus::Pending,
            ]);

            $agency->handledCategories()->sync($categories->pluck('id'));

            $pic = User::create([
                'name' => $data['pic_name'],
                'username' => $data['username'],
                'email' => $data['official_email'],
                'password' => $data['password'],
                'phone' => $data['official_phone'],
                'agency_id' => $agency->id,
            ]);

            $pic->assignRole(UserRole::AdminInstansi->value);

            return $agency;
        });
    }

    /**
     * Kategori yang dipilih instansi saat mendaftar.
     *
     * @param  array<int, int>  $categoryIds
     * @return Collection<int, ReportCategory>
     */
    public function categories(array $categoryIds): Collection
    {
        return ReportCategory::whereIn('id', $categoryIds)->get();
    }
}
