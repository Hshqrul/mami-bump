<?php

namespace Database\Factories;

use App\Models\WeeklyContent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeeklyContent>
 */
class WeeklyContentFactory extends Factory
{
    protected $model = WeeklyContent::class;

    public function definition(): array
    {
        return [
            'week' => fake()->unique()->numberBetween(4, 42),
            'baby_size_fruit' => 'jagung',
            'baby_size_emoji' => '🌽',
            'length_cm' => 30.0,
            'weight_g' => 600.0,
            'baby_development' => fake()->sentence(),
            'mother_changes' => fake()->sentence(),
            'tips' => fake()->sentence(),
        ];
    }
}
