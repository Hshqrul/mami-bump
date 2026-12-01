<?php

namespace Database\Seeders;

use App\Models\WeeklyContent;
use Illuminate\Database\Seeder;

class WeeklyContentSeeder extends Seeder
{
    /**
     * Seeds weeks 4–42 (idempotent).
     *
     * TODO(medical-review): content in database/seeders/data/weekly_contents.php
     * must be reviewed by a medical professional before launch.
     */
    public function run(): void
    {
        $rows = require database_path('seeders/data/weekly_contents.php');

        foreach ($rows as $week => [$fruit, $emoji, $length, $weight, $development, $mother, $tips]) {
            WeeklyContent::updateOrCreate(['week' => $week], [
                'baby_size_fruit' => $fruit,
                'baby_size_emoji' => $emoji,
                'length_cm' => $length,
                'weight_g' => $weight,
                'baby_development' => $development,
                'mother_changes' => $mother,
                'tips' => $tips,
            ]);
        }
    }
}
