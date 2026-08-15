<?php

namespace Database\Factories;

use App\Enums\BaliRegency;
use App\Enums\ReportStatus;
use App\Models\Agency;
use App\Models\Report;
use App\Models\ReportCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    protected $model = Report::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $category = ReportCategory::factory();

        // Titik disebar di sekitar pusat salah satu kabupaten/kota Bali agar
        // koordinat, kolom regency, dan filter daerah selalu konsisten.
        $regency = fake()->randomElement(BaliRegency::cases());
        [$latitude, $longitude] = $regency->center();

        return [
            'user_id' => User::factory(),
            'title' => 'Jalan berlubang di '.fake()->streetName(),
            'description' => fake()->paragraph(),
            'category_id' => $category,
            'agency_id' => Agency::factory(),
            'address_text' => fake()->streetAddress().', '.$regency->label(),
            'regency' => $regency->value,
            'latitude' => round($latitude + fake()->randomFloat(5, -0.02, 0.02), 7),
            'longitude' => round($longitude + fake()->randomFloat(5, -0.02, 0.02), 7),
            'damage_level' => fake()->randomElement(['ringan', 'sedang', 'berat']),
            'status' => ReportStatus::BaruMasuk->value,
            'sla_deadline' => now()->addDays(7),
            'reporter_count' => 1,
        ];
    }

    public function inRegency(BaliRegency $regency): static
    {
        [$latitude, $longitude] = $regency->center();

        return $this->state(fn () => [
            'regency' => $regency->value,
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);
    }

    public function status(ReportStatus $status): static
    {
        return $this->state(fn () => ['status' => $status->value]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => ['sla_deadline' => now()->subDay()]);
    }
}
