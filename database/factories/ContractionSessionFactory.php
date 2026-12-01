<?php

namespace Database\Factories;

use App\Models\ContractionSession;
use App\Models\Pregnancy;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ContractionSession>
 */
class ContractionSessionFactory extends Factory
{
    protected $model = ContractionSession::class;

    public function definition(): array
    {
        $start = now()->subHours(3);

        return [
            'pregnancy_id' => Pregnancy::factory(),
            'client_uuid' => (string) Str::uuid(),
            'started_at' => $start,
            'ended_at' => $start->copy()->addMinutes(20),
        ];
    }
}
