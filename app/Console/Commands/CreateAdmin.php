<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email} {name=Administrator}';

    protected $description = 'Create or restore an administrator account';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Provide a valid email address.');

            return self::FAILURE;
        }

        $password = $this->secret('Password (minimum 8 characters)');
        if (! is_string($password) || strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();
        if ($user !== null && $user->deleted_at === null) {
            $this->error('An admin with that email already exists.');

            return self::FAILURE;
        }

        $attributes = [
            'name' => (string) $this->argument('name'),
            'email' => $email,
            'password_hash' => Hash::make($password),
            'is_active' => 1,
            'must_change_password' => 1,
            'session_version' => $user === null ? 1 : (int) $user->session_version + 1,
            'deleted_at' => null,
        ];

        if ($user === null) {
            User::query()->create($attributes);
        } else {
            $user->forceFill($attributes)->save();
        }

        $this->info($user === null ? "Admin created: {$email}" : "Admin restored: {$email}");

        return self::SUCCESS;
    }
}
