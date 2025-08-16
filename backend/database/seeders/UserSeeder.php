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
        // 管理者ユーザーを作成
        User::create([
            'name' => '管理者 太郎',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'annual_leave_days' => 20,
            'carryover_days' => 0,
        ]);

        // 従業員ユーザーを作成
        User::create([
            'name' => '山田 太郎',
            'email' => 'yamada@example.com',
            'password' => Hash::make('password'),
            'role' => 'employee',
            'annual_leave_days' => 20,
            'carryover_days' => 2,
        ]);

        User::create([
            'name' => '佐藤 花子',
            'email' => 'sato@example.com',
            'password' => Hash::make('password'),
            'role' => 'employee',
            'annual_leave_days' => 20,
            'carryover_days' => 0,
        ]);

        User::create([
            'name' => '田中 次郎',
            'email' => 'tanaka@example.com',
            'password' => Hash::make('password'),
            'role' => 'employee',
            'annual_leave_days' => 15,
            'carryover_days' => 5,
        ]);
    }
}
