<?php

namespace Database\Seeders;

use App\Enums\DashboardRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    private const array USERS = [
        [
            'name' => 'admin',
            'email' => 'admin@carbonnetwork.dev',
            'password' => 'test',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // The password is public, so this account must never exist on a shared server.
        if (! app()->environment(['local', 'testing'])) {
            $this->command->warn('UserSeeder skipped: it only runs in the local environment.');

            return;
        }

        foreach (self::USERS as $userData) {
            $user = User::query()->updateOrCreate(
                [
                    'email' => $userData['email'],
                ],
                [
                    'name' => $userData['name'],
                    'password' => bcrypt($userData['password']),
                ]
            );

            $user->assignRole(DashboardRole::Superadmin);

            // Create a personal access token for the user
            // $token = $user->createToken('minecraft-server', ['player-location:read'])->plainTextToken;
            // $this->command->info("User '{$user->name}' created with token '{$token}'.");
        }
    }
}
