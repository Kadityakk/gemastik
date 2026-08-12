<?php

namespace Database\Factories;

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

        return [
            'user_id' => User::factory(),
            'title' => 'Jalan berlubang di '.fake()->streetName(),
            'description' => fake()->paragraph(),
            'category_id' => $category,
            'agency_id' => Agency::factory(),
            'address_text' => fake()->address(),
            'latitude' => fake()->latitude(-8.2, -5.9),
            'longitude' => fake()->longitude(106.6, 112.8),
            'damage_level' => fake()->randomElement(['ringan', 'sedang', 'berat']),
            'status' => ReportStatus::BaruMasuk->value,
            'sla_deadline' => now()->addDays(7),
            'reporter_count' => 1,
        ];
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
