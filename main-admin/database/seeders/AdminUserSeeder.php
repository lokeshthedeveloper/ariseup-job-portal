<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Admin::updateOrCreate(
            ['email' => 'admin@ariseup.com'],
            [
                'name'           => 'Ariseup Admin',
                'password'       => bcrypt('password123'),
                'is_super_admin' => true,
                'is_active'      => true,
            ]
        );
    }
}
