<?php

namespace Database\Seeders;

use App\Enums\CompetencyCriticality;
use App\Enums\PositionStatus;
use App\Models\Competency;
use App\Models\Organization;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed a demo organization with an admin, a recruiter, and a demo position
     * with competencies. Real launch rubrics are authored in Phase 3 — this is
     * just enough dev data to exercise the schema. Idempotent via updateOrCreate.
     */
    public function run(): void
    {
        $org = Organization::updateOrCreate(
            ['slug' => 'demo-agency'],
            ['name' => 'Demo Recruitment Agency', 'retention_days' => 365],
        );

        $admin = User::updateOrCreate(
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

        $position = Position::updateOrCreate(
            ['organization_id' => $org->id, 'title' => 'Senior PostgreSQL Engineer'],
            [
                'created_by_user_id' => $admin->id,
                'description' => 'Owns query performance and data modeling for a high-volume platform.',
                'status' => PositionStatus::Open,
            ],
        );

        $competencies = [
            ['Query optimization', 'query-optimization', CompetencyCriticality::MustVerify, 80],
            ['Indexing strategy', 'indexing-strategy', CompetencyCriticality::MustVerify, 70],
            ['Schema & data modeling', 'schema-data-modeling', CompetencyCriticality::ShouldVerify, 50],
        ];

        foreach ($competencies as $i => [$name, $slug, $criticality, $weight]) {
            Competency::updateOrCreate(
                ['position_id' => $position->id, 'slug' => $slug],
                [
                    'organization_id' => $org->id,
                    'name' => $name,
                    'criticality' => $criticality,
                    'weight' => $weight,
                    'display_order' => $i,
                ],
            );
        }
    }
}
