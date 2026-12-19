<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * php artisan reed:create-admin
 * php artisan reed:create-admin --email=you@example.com --name="Your Name" --role=super_admin
 *
 * The password is asked for interactively (hidden), or read from the REED_ADMIN_PASSWORD
 * environment variable with --no-interaction. It is never accepted as a command-line
 * option, so it can't end up in shell history.
 */
class CreateAdmin extends Command
{
    protected $signature = 'reed:create-admin
        {--email= : Email address used to sign in}
        {--name= : Display name}
        {--role=super_admin : super_admin or admin}
        {--promote : If the email already exists, give that account the role (and the new password, if one is entered)}';

    protected $description = 'Create a REED administrator account (or promote an existing one)';

    public function handle(): int
    {
        $role = (string) $this->option('role');
        if (! in_array($role, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN], true)) {
            $this->error('--role must be super_admin or admin.');

            return self::INVALID;
        }

        $email = mb_strtolower(trim((string) ($this->option('email') ?: $this->ask('Email address'))));
        $existing = User::where('email', $email)->first();

        if ($existing && ! $this->option('promote')) {
            $this->error("An account with {$email} already exists. Re-run with --promote to make it an administrator.");

            return self::FAILURE;
        }

        $name = (string) ($this->option('name') ?: ($existing?->name ?? $this->ask('Display name', 'REED Admin')));
        $password = (string) env('REED_ADMIN_PASSWORD', '');
        if ($password === '' && $this->input->isInteractive()) {
            $password = (string) $this->secret('Password (min. 8 characters, letters and numbers)');
            if ($password !== (string) $this->secret('Repeat the password')) {
                $this->error('The passwords do not match.');

                return self::FAILURE;
            }
        }

        $rules = [
            'email' => ['required', 'email:rfc', 'max:255'],
            'name' => ['required', 'string', 'min:2', 'max:40'],
            'password' => [$existing ? 'nullable' : 'required', Password::defaults()],
        ];
        $validator = Validator::make(compact('email', 'name', 'password'), $rules);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = $existing ?? new User(['email' => $email]);
        $user->name = $name;
        if ($password !== '') {
            $user->password = $password;
        }
        $user->role = $role;
        $user->is_active = true;
        $user->email_verified_at ??= now();
        $user->save();

        $this->info(($existing ? 'Updated' : 'Created').' '.User::ROLES[$role]." account: {$email}");
        $this->line('Sign in at '.url('/admin/login'));

        return self::SUCCESS;
    }
}
