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
        $accounts = [
            [
                'name' => 'Staff Purchasing',
                'email' => 'purchasing@takar.test',
                'role' => User::ROLE_PURCHASING,
                'outlet_name' => null,
            ],
            [
                'name' => 'Staf Outlet Sekala',
                'email' => 'outletsekala@takar.test',
                'role' => User::ROLE_OUTLET,
                'outlet_name' => 'Outlet Sekala',
            ],
            [
                'name' => 'Staf Outlet Atap Langit',
                'email' => 'outletataplangit@takar.test',
                'role' => User::ROLE_OUTLET,
                'outlet_name' => 'Outlet Atap Langit',
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'outlet_name' => $account['outlet_name'],
                    'email_verified_at' => now(),
                    'password' => 'password',
                ],
            );
        }
    }
}
