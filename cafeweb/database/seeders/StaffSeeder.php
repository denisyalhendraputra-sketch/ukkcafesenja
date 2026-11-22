<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class StaffSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['phone' => '081234567890'],
            [
                'name' => 'Manager',
                'role' => 'manager',
                'password' => 'manager123',
                'must_change_password' => false,
            ]
        );

        User::updateOrCreate(
            ['phone' => '081234567891'],
            [
                'name' => 'Kasir',
                'role' => 'cashier',
                'password' => 'kasir12345',
                'must_change_password' => false,
            ]
        );
    }
}