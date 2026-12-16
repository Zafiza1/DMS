<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DmsSeeder::class);

        // Synthetic fleet is for development/testing only (APR-0005 D-06).
        if (! app()->environment('production')) {
            $this->call(FleetSeeder::class);
            $this->call(DemoSeeder::class);
        }
    }
}
