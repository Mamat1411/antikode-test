<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\PointTransactionService;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(PointTransactionService $pointTransactionService): void
    {
        // User::factory(10)->create();

        User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);

        $member = User::factory()->create([
            'name' => 'Member User',
            'email' => 'member@example.com',
        ]);
        $pointTransactionService->topUp($member, PointTransactionService::REGISTRATION_BONUS);
    }
}
