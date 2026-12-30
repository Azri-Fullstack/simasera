<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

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
                'username' => 'admin',
                'name' => 'Administrator SIMASERA',
                'email' => 'admin@simasera.test',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'is_active' => true,
            ],
            [
                'username' => 'petugas',
                'name' => 'Petugas Distribusi',
                'email' => 'petugas@simasera.test',
                'password' => Hash::make('password123'),
                'role' => 'petugas',
                'is_active' => true,
            ],
            [
                'username' => '202515001',
                'name' => 'Ahmad Azri Al Ikhsan',
                'email' => '202515001@student.cwe.ac.id',
                'password' => Hash::make('password123'),
                'role' => 'mahasiswa',
                'is_active' => true,
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['username' => $account['username']],
                $account
            );
        }
    }
}
