<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Pregnancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    public function definition(): array
    {
        return [
            'pregnancy_id' => Pregnancy::factory(),
            'title' => fake()->randomElement(['Pemeriksaan antenatal', 'Imbasan ultrasound', 'Ujian darah', 'Temu janji O&G']),
            'type' => fake()->randomElement(Appointment::TYPES),
            'location' => 'Klinik Kesihatan '.fake()->city(),
            'datetime' => now()->addDays(fake()->numberBetween(1, 30))->setTime(9, 30),
            'notes' => null,
            'reminder_minutes_before' => 60,
        ];
    }

    public function past(): static
    {
        return $this->state(fn () => ['datetime' => now()->subDays(fake()->numberBetween(2, 30))->setTime(9, 30)]);
    }

    public function completed(): static
    {
        return $this->state(fn () => ['completed_at' => now()]);
    }
}
