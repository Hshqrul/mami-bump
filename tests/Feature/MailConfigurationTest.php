<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

test('the resend mailer can be used in production once an API key is configured', function () {
    config(['mail.default' => 'resend', 'services.resend.key' => 're_test_key']);

    // Resolving the transport fails if resend/resend-php is missing or the mailer is not configured.
    $transport = app('mail.manager')->mailer('resend')->getSymfonyTransport();

    expect((string) $transport)->toBe('resend');
});

test('the password reset link email goes out through the notification system', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class);
});
