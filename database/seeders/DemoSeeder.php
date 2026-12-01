<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\HealthLog;
use App\Models\Pregnancy;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Local-only demo account: demo@mamibump.test / password
 *
 * Run `php artisan db:seed --class=DemoSeeder` – or pass an existing user's
 * email via the DEMO_EMAIL env var to add sample activity to that account.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::updateOrCreate(['email' => 'demo@mamibump.test'], [
            'name' => 'Aisyah Demo',
            'password' => 'password',
            'consented_at' => now(),
            'consent_version' => config('mami.consent_version'),
            'locale' => 'ms',
        ]);

        $user->pregnancies()->active()->update(['status' => Pregnancy::STATUS_ENDED]);
        $pregnancy = Pregnancy::factory()->for($user)->atWeek(24, 3)->create(['baby_nickname' => 'Baby Bump']);

        $this->seedActivity($pregnancy);
    }

    public function seedActivity(Pregnancy $pregnancy): void
    {
        // 40 days of readings: slowly rising weight, mostly normal BP/sugar, a few high readings.
        foreach (range(40, 0, -2) as $i => $daysAgo) {
            HealthLog::create([
                'pregnancy_id' => $pregnancy->id,
                'logged_at' => now()->subDays($daysAgo)->setTime(8, 30),
                'weight_kg' => round(60 + (40 - $daysAgo) * 0.07 + (($i % 3) * 0.1), 1),
                'systolic' => 112 + ($i % 5) * 3 + ($daysAgo < 4 ? 22 : 0),
                'diastolic' => 72 + ($i % 4) * 2 + ($daysAgo < 4 ? 12 : 0),
                'blood_sugar_mmol' => round(4.4 + ($i % 6) * 0.15, 1),
                'sugar_context' => 'puasa',
                'symptoms' => $i % 2 ? ['letih', 'sakit_belakang'] : ['mual'],
                'mood' => 3 + ($i % 3),
            ]);
            if ($i % 4 === 0) {
                HealthLog::create([
                    'pregnancy_id' => $pregnancy->id,
                    'logged_at' => now()->subDays($daysAgo)->setTime(14, 0),
                    'blood_sugar_mmol' => round(6.2 + ($i % 5) * 0.3, 1),
                    'sugar_context' => 'selepas_makan',
                ]);
            }
        }

        Appointment::factory()->for($pregnancy)->create(['title' => 'Pemeriksaan antenatal', 'type' => 'klinik_kesihatan', 'datetime' => now()->addDays(5)->setTime(9, 30)]);
        Appointment::factory()->for($pregnancy)->create(['title' => 'Ujian MGTT', 'type' => 'mgtt', 'datetime' => now()->addDays(12)->setTime(8, 0)]);
        Appointment::factory()->for($pregnancy)->past()->completed()->create(['title' => 'Imbasan anatomi', 'type' => 'scan']);
    }
}
