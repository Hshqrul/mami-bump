<?php

use App\Models\User;

test('registration screen can be rendered', function () {
    $this->get('/register')->assertOk();
});

test('new users can register with PDPA consent and are sent to onboarding', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'consent' => true,
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('onboarding.show', absolute: false));

    $user = User::where('email', 'test@example.com')->firstOrFail();
    expect($user->consented_at)->not->toBeNull()
        ->and($user->consent_version)->toBe(config('mami.consent_version'));
});

test('registration is refused without consent', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors('consent');
    $this->assertGuest();
    expect(User::count())->toBe(0);
});
