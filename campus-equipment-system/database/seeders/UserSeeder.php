<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'System Admin',  'email' => 'admin@example.com',   'role' => 'admin',   'student_staff_id' => 'ADMIN001'],
            ['name' => 'Test Staff',    'email' => 'staff@example.com',   'role' => 'staff',   'student_staff_id' => 'STAFF001'],
            ['name' => 'Test Student',  'email' => 'student@example.com', 'role' => 'student', 'student_staff_id' => 'STU001'],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrNew(['email' => $account['email']]);

            // role is not mass assignable, so it must be set explicitly.
            $user->forceFill([
                'name' => $account['name'],
                'student_staff_id' => $account['student_staff_id'],
                'role' => $account['role'],
                'account_status' => 'active',
                'password' => 'Password123!',
            ])->save();
        }
    }
}