<?php

namespace Database\Factories;

use App\Models\Pregnancy;
use App\Models\User;
use App\Services\PregnancyCalculator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pregnancy>
 */
class PregnancyFactory extends Factory
{
    protected $model = Pregnancy::class;

    public function definition(): array
    {
        $lmp = now()->subDays(fake()->numberBetween(30, 230))->startOfDay();

        return [
            'user_id' => User::factory(),
            'lmp_date' => $lmp->toDateString(),
            'edd_date' => PregnancyCalculator::eddFromLmp($lmp)->toDateString(),
            'edd_source' => 'lmp',
            'baby_nickname' => fake()->optional()->firstName(),
            'status' => Pregnancy::STATUS_ACTIVE,
        ];
    }

    /** Pregnancy that is exactly $weeks weeks + $days days along today. */
    public function atWeek(int $weeks, int $days = 0): static
    {
        return $this->state(function () use ($weeks, $days) {
            $lmp = now()->startOfDay()->subDays($weeks * 7 + $days);

            return [
                'lmp_date' => $lmp->toDateString(),
                'edd_date' => PregnancyCalculator::eddFromLmp($lmp)->toDateString(),
            ];
        });
    }

    public function delivered(): static
    {
        return $this->state(['status' => Pregnancy::STATUS_DELIVERED]);
    }
}
