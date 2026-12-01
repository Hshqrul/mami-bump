<?php

use App\Models\Appointment;
use App\Models\Pregnancy;
use App\Models\User;
use App\Notifications\AppointmentReminder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\WebPushMessage;

beforeEach(function () {
    Notification::fake();
    $this->user = User::factory()->create();
    $this->user->updatePushSubscription('https://push.example.test/abc', 'p256dh-key', 'auth-token', 'aesgcm');
    $this->pregnancy = Pregnancy::factory()->for($this->user)->atWeek(20)->create();
});

test('a due reminder is pushed once', function () {
    $a = Appointment::factory()->for($this->pregnancy)->create(['datetime' => now()->addMinutes(30), 'reminder_minutes_before' => 60]);

    $this->artisan('appointments:send-reminders')->assertSuccessful();
    Notification::assertSentToTimes($this->user, AppointmentReminder::class, 1);
    expect($a->fresh()->reminder_sent_at)->not->toBeNull();

    $this->artisan('appointments:send-reminders')->assertSuccessful();
    Notification::assertSentToTimes($this->user, AppointmentReminder::class, 1);
});

test('reminders that are not yet due are not sent', function () {
    Appointment::factory()->for($this->pregnancy)->create(['datetime' => now()->addHours(5), 'reminder_minutes_before' => 60]);

    $this->artisan('appointments:send-reminders');

    Notification::assertNothingSent();
});

test('appointments without a reminder, completed ones and ones already over are skipped', function () {
    Appointment::factory()->for($this->pregnancy)->create(['datetime' => now()->addMinutes(10), 'reminder_minutes_before' => null]);
    Appointment::factory()->for($this->pregnancy)->completed()->create(['datetime' => now()->addMinutes(10), 'reminder_minutes_before' => 60]);
    $over = Appointment::factory()->for($this->pregnancy)->create(['datetime' => now()->subMinutes(10), 'reminder_minutes_before' => 60]);

    $this->artisan('appointments:send-reminders');

    Notification::assertNothingSent();
    expect($over->fresh()->reminder_sent_at)->not->toBeNull(); // disarmed
});

test('users without a push subscription are not notified but the reminder is disarmed', function () {
    $other = User::factory()->create();
    $a = Appointment::factory()->for(Pregnancy::factory()->for($other)->atWeek(12)->create())
        ->create(['datetime' => now()->addMinutes(30), 'reminder_minutes_before' => 60]);

    $this->artisan('appointments:send-reminders');

    Notification::assertNotSentTo($other, AppointmentReminder::class);
    expect($a->fresh()->reminder_sent_at)->not->toBeNull();
});

test('the push message is in Bahasa Melayu and opens the appointments page', function () {
    $a = Appointment::factory()->for($this->pregnancy)->create(['title' => 'Imbasan', 'datetime' => now()->addHour()]);

    $message = (new AppointmentReminder($a))->toWebPush($this->user, new AppointmentReminder($a));
    $array = $message->toArray();

    expect($message)->toBeInstanceOf(WebPushMessage::class)
        ->and($array['title'])->toContain('temu janji')
        ->and($array['body'])->toContain('Imbasan')
        ->and($array['data']['url'])->toBe('/temujanji');
});

test('the scheduler runs the reminder command every minute', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains($e->command, 'appointments:send-reminders'));

    expect($event)->not->toBeNull()->and($event->expression)->toBe('* * * * *');
});

test('a device can subscribe and unsubscribe to push', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/push/subscribe', [
        'endpoint' => 'https://push.example.test/device-1',
        'keys' => ['p256dh' => 'abc', 'auth' => 'def'],
    ])->assertCreated();
    expect($user->pushSubscriptions()->count())->toBe(1);

    $this->actingAs($user)->deleteJson('/push/subscribe', ['endpoint' => 'https://push.example.test/device-1'])->assertOk();
    expect($user->pushSubscriptions()->count())->toBe(0);
});

test('push subscription requires an https endpoint and a signed-in user', function () {
    $this->postJson('/push/subscribe', [])->assertUnauthorized();

    $this->actingAs(User::factory()->create())->postJson('/push/subscribe', [
        'endpoint' => 'http://insecure.test/x',
        'keys' => ['p256dh' => 'abc', 'auth' => 'def'],
    ])->assertUnprocessable();
});
