<?php

namespace Database\Seeders;

use App\Enums\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::statement(
            'INSERT INTO users (company_id, name, email, role, email_verified_at, password, remember_token, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)',
            [
                null,
                'Super Admin',
                'superadmin@example.com',
                Role::SuperAdmin->value,
                now(),
                Hash::make('password'),
                null,
            ]
        );
    }
}
