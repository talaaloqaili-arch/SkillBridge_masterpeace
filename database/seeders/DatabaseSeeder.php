<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            CatalogSeeder::class, // categories + skills
            UserSeeder::class,    // admin + students, their skills and availability
            DemoActivitySeeder::class, // listings, exchanges, sessions, messages, reviews, notifications…
            ExchangePagesSeeder::class,
            DashboardSampleSeeder::class,
        ]);

        if (app()->environment('local', 'testing')) {
            $this->call(AdminNotificationSeeder::class);
        }
    }
}
