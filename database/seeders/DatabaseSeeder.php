<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            WeeklyContentSeeder::class,
        ]);

        // Demo data (users, pregnancy, logs) only in local development.
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
