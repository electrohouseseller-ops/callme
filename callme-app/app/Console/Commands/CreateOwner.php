<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateOwner extends Command
{
    protected $signature = 'callme:create-owner {--name=} {--email=}';

    protected $description = 'Create the owner account (asks for the password, never stores it in code)';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Owner name');
        $email = $this->option('email') ?: $this->ask('Owner email');
        if (User::where('email', $email)->exists()) {
            $this->error('A user with this email already exists.');

            return self::FAILURE;
        }
        $password = $this->secret('Password (at least 8 characters)');
        if (strlen((string) $password) < 8) {
            $this->error('The password is too short.');

            return self::FAILURE;
        }
        User::create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => 'owner', 'is_active' => true]);
        $this->info("Owner $email created. You can now sign in.");

        return self::SUCCESS;
    }
}
