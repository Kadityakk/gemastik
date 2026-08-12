<?php

namespace Database\Factories;

use App\Enums\VerificationStatus;
use App\Models\Agency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Agency>
 */
class AgencyFactory extends Factory
{
    protected $model = Agency::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Dinas '.fake()->word().' Kabupaten '.fake()->city(),
            'agency_type' => fake()->randomElement(['Dinas PU', 'Dinas Perhubungan', 'Pemerintah Kota/Kabupaten']),
            'category_handled' => 'Jalan raya, Trotoar',
            'coverage_area' => fake()->city(),
            'address' => fake()->address(),
            'pic_name' => fake()->name(),
            'pic_position' => 'Kepala Bidang',
            'official_email' => fake()->companyEmail(),
            'official_phone' => '0812'.fake()->numerify('########'),
            'legal_document_path' => 'legal-documents/contoh-sk.pdf',
            'verification_status' => VerificationStatus::Approved->value,
            'verified_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'verification_status' => VerificationStatus::Pending->value,
            'verified_at' => null,
            'verified_by' => null,
        ]);
    }

    public function rejected(string $reason = 'Dokumen legalitas tidak sah.'): static
    {
        return $this->state(fn () => [
            'verification_status' => VerificationStatus::Rejected->value,
            'rejection_reason' => $reason,
            'verified_at' => now(),
        ]);
    }
}
