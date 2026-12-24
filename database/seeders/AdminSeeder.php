<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Private owner account, created only when ADMIN_EMAIL and ADMIN_PASSWORD
 * are provided through the environment. No credentials live in code.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (!$email || !$password) {
            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'fname' => env('ADMIN_FIRST_NAME', 'Admin'),
                'lname' => env('ADMIN_LAST_NAME', 'User'),
                'password' => Hash::make($password),
                'phone' => env('ADMIN_PHONE'),
                'type' => User::TYPE_OWNER,
            ]
        );
    }
}
