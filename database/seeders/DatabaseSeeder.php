<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed a demo organization with an admin and a recruiter.
     *
     * These are the known credentials the Phase 1 GATE logs in with. Idempotent
     * via updateOrCreate so reseeding never duplicates the demo accounts.
     */
    public function run(): void
    {
        $org = Organization::updateOrCreate(
            ['slug' => 'demo-agency'],
            ['name' => 'Demo Recruitment Agency'],
        );

        User::updateOrCreate(
            ['email' => 'admin@suri.test'],
            [
                'name' => 'Demo Admin',
                'organization_id' => $org->id,
                'role' => 'admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        User::updateOrCreate(
            ['email' => 'recruiter@suri.test'],
            [
                'name' => 'Demo Recruiter',
                'organization_id' => $org->id,
                'role' => 'recruiter',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );
    }
}
