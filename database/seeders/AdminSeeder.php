<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates the first Super Admin from environment variables, if they are set:
 *   REED_ADMIN_EMAIL, REED_ADMIN_PASSWORD, REED_ADMIN_NAME (optional)
 * No credentials are stored in the code. Alternatively run: php artisan reed:create-admin
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = mb_strtolower(trim((string) env('REED_ADMIN_EMAIL', '')));
        $password = (string) env('REED_ADMIN_PASSWORD', '');

        if ($email === '' || $password === '') {
            $this->command?->warn('No admin created: set REED_ADMIN_EMAIL and REED_ADMIN_PASSWORD, or run `php artisan reed:create-admin`.');

            return;
        }
        if (mb_strlen($password) < 8) {
            $this->command?->error('REED_ADMIN_PASSWORD must be at least 8 characters. No admin created.');

            return;
        }
        if (User::where('email', $email)->exists()) {
            $this->command?->info("Admin {$email} already exists; left unchanged.");

            return;
        }

        $user = new User(['name' => env('REED_ADMIN_NAME', 'REED Admin'), 'email' => $email, 'password' => $password]);
        $user->role = User::ROLE_SUPER_ADMIN;
        $user->is_active = true;
        $user->email_verified_at = now();
        $user->save();

        $this->command?->info("Super Admin {$email} created.");
    }
}
