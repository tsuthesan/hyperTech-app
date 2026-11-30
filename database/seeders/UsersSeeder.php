<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UsersSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Hyper Tech Admin',
                'email' => env('SEED_ADMIN_EMAIL', 'admin@hypertech.test'),
                'password' => env('SEED_ADMIN_PASSWORD'),
                'role' => 'admin',
            ],
            [
                'name' => 'Hyper Tech Accountant',
                'email' => env('SEED_ACCOUNTANT_EMAIL', 'accountant@hypertech.test'),
                'password' => env('SEED_ACCOUNTANT_PASSWORD'),
                'role' => 'accountant',
            ],
            [
                'name' => 'Hyper Tech Inventory',
                'email' => env('SEED_INVENTORY_EMAIL', 'inventory@hypertech.test'),
                'password' => env('SEED_INVENTORY_PASSWORD'),
                'role' => 'inventory staff',
            ],
            [
                'name' => 'Hyper Tech Cashier',
                'email' => env('SEED_CASHIER_EMAIL', 'cashier@hypertech.test'),
                'password' => env('SEED_CASHIER_PASSWORD'),
                'role' => 'cashier',
            ],
            [
                'name' => 'Hyper Tech Guest',
                'email' => env('SEED_GUEST_EMAIL', 'guest@hypertech.test'),
                'password' => env('SEED_GUEST_PASSWORD'),
                'role' => 'guest',
            ],
        ];

        // Check duplicate email addresses.
        $emails = array_map(
            fn ($user) => strtolower(trim($user['email'])),
            $users
        );

        if (count($emails) !== count(array_unique($emails))) {
            throw new \RuntimeException(
                'Duplicate email addresses found in UsersSeeder or .env. Each role must have a unique email.'
            );
        }

        foreach ($users as $data) {

            if (empty($data['email'])) {
                throw new \RuntimeException(
                    "Email is missing for {$data['role']}."
                );
            }

            if (empty($data['password'])) {
                throw new \RuntimeException(
                    "Please configure the password for {$data['role']} in your .env file."
                );
            }

            // Find the existing role.
            $role = Role::where('name', $data['role'])
                ->where('guard_name', 'web')
                ->firstOrFail();

            // Create user only if email does not already exist.
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make($data['password']),
                    'email_verified_at' => now(),
                ]
            );

            // Assign the correct role.
            $user->syncRoles([$role]);

            $this->command->info(
                "{$user->name} | {$user->email} | Role: {$data['role']}"
            );
        }
    }
}
