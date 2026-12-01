<?php

namespace Database\Factories;

use App\Models\HealthLog;
use App\Models\Pregnancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HealthLog>
 */
class HealthLogFactory extends Factory
{
    protected $model = HealthLog::class;

    public function definition(): array
    {
        return [
            'pregnancy_id' => Pregnancy::factory(),
            'logged_at' => now()->subDays(fake()->numberBetween(0, 20)),
            'weight_kg' => fake()->randomFloat(1, 55, 75),
            'systolic' => fake()->numberBetween(100, 125),
            'diastolic' => fake()->numberBetween(60, 80),
            'blood_sugar_mmol' => fake()->randomFloat(1, 4.0, 4.9),
            'sugar_context' => 'puasa',
            'symptoms' => [],
            'mood' => fake()->numberBetween(3, 5),
            'notes' => null,
        ];
    }
}
