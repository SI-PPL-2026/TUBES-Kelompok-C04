<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CreateUser extends Command
{
    protected $signature = 'app:user:create';

    protected $description = 'Create a user account for signing in to the inventory system';

    public function handle(): int
    {
        $name = $this->ask('Name');
        $email = $this->ask('Email');
        $role = $this->choice('Role', User::roles(), User::ROLE_PURCHASING);
        $outletName = $role === User::ROLE_OUTLET
            ? $this->ask('Outlet name')
            : null;
        $password = $this->secret('Password');
        $passwordConfirmation = $this->secret('Confirm password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'outlet_name' => $outletName,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(User::roles())],
            'outlet_name' => ['nullable', 'required_if:role,outlet', 'string', 'max:120'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'outlet_name' => $role === User::ROLE_OUTLET ? trim((string) $outletName) : null,
            'password' => $password,
        ]);

        $this->info("User account created with role [{$role}].");

        return self::SUCCESS;
    }
}
