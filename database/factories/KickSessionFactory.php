<?php

namespace Database\Factories;

use App\Models\KickSession;
use App\Models\Pregnancy;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<KickSession>
 */
class KickSessionFactory extends Factory
{
    protected $model = KickSession::class;

    public function definition(): array
    {
        $start = now()->subDays(fake()->numberBetween(0, 10))->setTime(20, 0);
        $stamps = collect(range(1, 10))->map(fn ($i) => $start->copy()->addMinutes($i * 3)->toIso8601String())->all();

        return [
            'pregnancy_id' => Pregnancy::factory(),
            'client_uuid' => (string) Str::uuid(),
            'started_at' => $start,
            'ended_at' => $start->copy()->addMinutes(30),
            'kick_count' => 10,
            'kick_timestamps' => $stamps,
        ];
    }
}
