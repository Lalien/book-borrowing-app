<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Creates (or updates) the staff login from STAFF_USERNAME / STAFF_PASSWORD in .env,
 * so the password never lives in the code.
 *   php artisan db:seed --class=StaffUserSeeder
 */
class StaffUserSeeder extends Seeder
{
    public function run(): void
    {
        $username = env('STAFF_USERNAME');
        $password = env('STAFF_PASSWORD');

        if (! $username || ! $password) {
            throw new RuntimeException('Set STAFF_USERNAME and STAFF_PASSWORD in .env first.');
        }

        User::updateOrCreate(
            ['username' => $username],
            ['name' => ucfirst($username), 'password' => $password], // hashed by the User model cast
        );
    }
}
