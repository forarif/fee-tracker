<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Fake demo logins for local use. The password for both is "password".
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create(['name' => 'Demo Admin', 'email' => 'admin@example.com']);
        User::factory()->create(['name' => 'Demo Staff', 'email' => 'staff@example.com']);
    }
}
