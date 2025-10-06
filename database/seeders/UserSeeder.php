<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin user
        User::create([
            'name' => 'Administrador',
            'email' => 'admin@ecommerce.com',
            'password' => Hash::make('admin123'),
            'phone' => '+1234567890',
            'address' => json_encode([
                'street' => '123 Admin Street',
                'city' => 'Admin City',
                'state' => 'Admin State',
                'postal_code' => '12345',
                'country' => 'Admin Country'
            ]),
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now()
        ]);

        // Regular users
        $users = [
            [
                'name' => 'Juan Pérez',
                'email' => 'juan@example.com',
                'password' => Hash::make('password123'),
                'phone' => '+1234567891',
                'address' => json_encode([
                    'street' => '456 User Street',
                    'city' => 'User City',
                    'state' => 'User State',
                    'postal_code' => '54321',
                    'country' => 'User Country'
                ]),
                'role' => 'customer',
                'is_active' => true,
                'email_verified_at' => now()
            ],
            [
                'name' => 'María García',
                'email' => 'maria@example.com',
                'password' => Hash::make('password123'),
                'phone' => '+1234567892',
                'address' => json_encode([
                    'street' => '789 Customer Ave',
                    'city' => 'Customer City',
                    'state' => 'Customer State',
                    'postal_code' => '98765',
                    'country' => 'Customer Country'
                ]),
                'role' => 'customer',
                'is_active' => true,
                'email_verified_at' => now()
            ],
            [
                'name' => 'Carlos López',
                'email' => 'carlos@example.com',
                'password' => Hash::make('password123'),
                'phone' => '+1234567893',
                'address' => json_encode([
                    'street' => '321 Client Road',
                    'city' => 'Client City',
                    'state' => 'Client State',
                    'postal_code' => '13579',
                    'country' => 'Client Country'
                ]),
                'role' => 'customer',
                'is_active' => true,
                'email_verified_at' => now()
            ]
        ];

        foreach ($users as $user) {
            User::create($user);
        }
    }
}
