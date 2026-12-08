<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * The owner account is never seeded with a shared password. Create it
     * explicitly with `php artisan app:create-owner`.
     */
    public function run(): void
    {
        if (app()->environment(['local', 'development'])) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
