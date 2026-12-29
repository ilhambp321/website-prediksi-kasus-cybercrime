<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $seed = function (): void {
            $this->call([
                CybercrimeDummySeeder::class,
            ]);
        };

        if (class_exists(\Laravel\Telescope\Telescope::class)) {
            \Laravel\Telescope\Telescope::withoutRecording($seed);
        } else {
            $seed();
        }
    }
}
