<?php

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('a user belongs to an organization', function () {
    $org = Organization::factory()->create();
    $user = User::factory()->for($org)->create();

    expect($user->organization)->toBeInstanceOf(Organization::class)
        ->and($user->organization->id)->toBe($org->id)
        ->and($org->users)->toHaveCount(1);
});

test('user role helpers reflect the role column', function () {
    $admin = User::factory()->admin()->create();
    $recruiter = User::factory()->create();

    expect($admin->isAdmin())->toBeTrue()
        ->and($admin->isRecruiter())->toBeFalse()
        ->and($recruiter->isRecruiter())->toBeTrue()
        ->and($recruiter->isAdmin())->toBeFalse();
});

test('sensitive 2FA columns are hidden from serialization', function () {
    $user = User::factory()->create();

    $array = $user->toArray();

    expect($array)->not->toHaveKey('two_factor_secret')
        ->and($array)->not->toHaveKey('two_factor_recovery_codes')
        ->and($array)->not->toHaveKey('password');
});

test('the demo seeder creates a demo org with an admin and a recruiter', function () {
    $this->seed(DatabaseSeeder::class);

    $org = Organization::where('slug', 'demo-agency')->first();

    expect($org)->not->toBeNull()
        ->and($org->users()->where('role', 'admin')->where('email', 'admin@suri.test')->exists())->toBeTrue()
        ->and($org->users()->where('role', 'recruiter')->where('email', 'recruiter@suri.test')->exists())->toBeTrue();
});

test('the seeder is idempotent and does not duplicate accounts', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Organization::where('slug', 'demo-agency')->count())->toBe(1)
        ->and(User::where('email', 'recruiter@suri.test')->count())->toBe(1);
});
