<?php

use App\Models\User;

// SURI is invite-only by default (Product Principle 6 / DPA). Public registration
// routes are gated by config('suri.registration_enabled'), false by default, so the
// routes are never registered and both endpoints 404.

test('registration screen is not available by default (invite-only)', function () {
    $this->get('/register')->assertNotFound();
});

test('users cannot self-register by default', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
    expect(User::where('email', 'test@example.com')->exists())->toBeFalse();
});
