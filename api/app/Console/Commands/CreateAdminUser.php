<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdminUser extends Command
{
    protected $signature = 'user:create-admin';
    protected $description = 'Create an administrator account interactively';

    public function handle(): int
    {
        $name = text('Name', required: true);
        $email = text('Email', required: true, validate: function ($value) {
            $validator = Validator::make(['email' => $value], ['email' => 'required|email|max:190|unique:users,email']);
            return $validator->errors()->first('email') ?: null;
        });
        $secret = password('Password (at least 8 characters)', required: true, validate: fn ($value) => strlen($value) >= 8 ? null : 'Password must be at least 8 characters.');
        $confirmation = password('Confirm password', required: true);
        if ($secret !== $confirmation) {
            $this->components->error('Passwords do not match.');
            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->components->error('That email address is already registered.');
            return self::FAILURE;
        }
        if (! confirm('Create administrator account?', default: true)) return self::FAILURE;
        User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($secret), 'role' => 'admin']);
        $this->components->info("Administrator {$email} created successfully.");
        return self::SUCCESS;
    }
}
