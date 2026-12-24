<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = [
            ['name' => 'Owner', 'email' => 'owner@gmail.com', 'role' => 'owner', 'is_active' => true],
            ['name' => 'Admin', 'email' => 'admin@gmail.com', 'role' => 'admin', 'is_active' => true],
            ['name' => 'PPIC Bahan Baku', 'email' => 'ppicBB@gmail.com', 'role' => 'ppic_bahanbaku', 'is_active' => true],
        ];

        foreach ($user as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                $data + [
                    'password' => Hash::make('password'),
                    'contact' => '08123457890',
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
