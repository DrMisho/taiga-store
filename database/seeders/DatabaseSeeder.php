<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Reference data only, safe to re-run in any environment. Demo content is
 * never seeded implicitly: `php artisan db:seed --class=DemoSeeder` (local only).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PlatformSeeder::class);
    }
}
