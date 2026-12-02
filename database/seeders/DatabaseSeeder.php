<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@tucasantuc.com'],
            [
                'name' => 'Administrator',
                'password' => 'TUCASA@2026',
            ],
        );

        $this->call(AccessSeeder::class);
        $this->call(CmsSeeder::class);
    }
}
