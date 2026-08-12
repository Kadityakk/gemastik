<?php

namespace Database\Factories;

use App\Models\Agency;
use App\Models\ReportCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportCategory>
 */
class ReportCategoryFactory extends Factory
{
    protected $model = ReportCategory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement([
                'Jalan Raya', 'Trotoar', 'Rambu Lalu Lintas',
                'Jembatan', 'APILL', 'Marka Jalan', 'PJU',
            ]),
            'default_sla_days' => fake()->numberBetween(3, 14),
            'default_agency_id' => Agency::factory(),
            'duplicate_alert_threshold' => 5,
        ];
    }
}
