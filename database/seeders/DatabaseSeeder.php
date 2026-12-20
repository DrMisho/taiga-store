<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Reference data (governorates, settings, parent/child categories, initial
 * admin) runs in every environment. In local environments, realistic sample
 * stores, products and promotional banners are also seeded idempotently.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PlatformSeeder::class);

        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
