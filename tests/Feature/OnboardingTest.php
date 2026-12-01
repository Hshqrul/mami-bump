<?php

use App\Models\Pregnancy;
use App\Models\User;

test('users without a pregnancy are redirected to onboarding', function () {
    $this->actingAs(User::factory()->create())
        ->get('/utama')
        ->assertRedirect(route('onboarding.show'));
});

test('onboarding page renders', function () {
    $this->actingAs(User::factory()->create())
        ->get('/onboarding')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Onboarding/Index'));
});

test('a user can start a pregnancy from the LMP date', function () {
    $user = User::factory()->create();
    $lmp = now()->subWeeks(10)->toDateString();

    $this->actingAs($user)->post('/onboarding', [
        'source' => 'lmp',
        'date' => $lmp,
        'baby_nickname' => '  Si Kecil ',
        'accept_disclaimer' => true,
    ])->assertRedirect(route('onboarding.complete'));

    $p = $user->activePregnancy()->first();
    expect($p->lmp_date->toDateString())->toBe($lmp)
        ->and($p->edd_date->toDateString())->toBe(now()->subWeeks(10)->addDays(280)->toDateString())
        ->and($p->edd_source)->toBe('lmp')
        ->and($p->baby_nickname)->toBe('Si Kecil');
});

test('a user can start a pregnancy from a doctor EDD', function () {
    $user = User::factory()->create();
    $edd = now()->addDays(120)->toDateString();

    $this->actingAs($user)->post('/onboarding', [
        'source' => 'doctor',
        'date' => $edd,
        'accept_disclaimer' => true,
    ])->assertRedirect(route('onboarding.complete'));

    $p = $user->activePregnancy()->first();
    expect($p->edd_date->toDateString())->toBe($edd)
        ->and($p->lmp_date->toDateString())->toBe(now()->addDays(120)->subDays(280)->toDateString())
        ->and($p->edd_source)->toBe('doctor')
        ->and($p->baby_nickname)->toBeNull();
});

test('the completion step and dashboard expose the calculated summary', function () {
    $user = User::factory()->create();
    Pregnancy::factory()->for($user)->atWeek(24, 3)->create();

    $this->actingAs($user)->get('/utama')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->where('pregnancy.weeks', 24)
        ->where('pregnancy.days', 3)
        ->where('pregnancy.trimester', 2)
    );
});

test('invalid dates and a missing disclaimer are rejected', function (array $payload, string $errorKey) {
    $this->actingAs(User::factory()->create())
        ->post('/onboarding', $payload + ['accept_disclaimer' => true])
        ->assertSessionHasErrors($errorKey);
})->with([
    'future LMP' => [['source' => 'lmp', 'date' => '2999-01-01'], 'date'],
    'LMP older than 42 weeks' => [['source' => 'lmp', 'date' => '2000-01-01'], 'date'],
    'EDD far in the past' => [['source' => 'doctor', 'date' => '2000-01-01'], 'date'],
    'unknown source' => [['source' => 'guess', 'date' => '2026-01-01'], 'source'],
    'missing date' => [['source' => 'lmp'], 'date'],
    'disclaimer not accepted' => [['source' => 'lmp', 'date' => '2026-01-01', 'accept_disclaimer' => false], 'accept_disclaimer'],
]);

test('only one pregnancy is active at a time', function () {
    $user = User::factory()->create();
    $old = Pregnancy::factory()->for($user)->create();

    $this->actingAs($user)->post('/onboarding', [
        'source' => 'lmp',
        'date' => now()->subWeeks(5)->toDateString(),
        'accept_disclaimer' => true,
    ]);

    expect($user->pregnancies()->active()->count())->toBe(1)
        ->and($old->fresh()->status)->toBe(Pregnancy::STATUS_ENDED);
});

test('users with an active pregnancy skip onboarding', function () {
    $user = User::factory()->create();
    Pregnancy::factory()->for($user)->create();

    $this->actingAs($user)->get('/onboarding')->assertRedirect(route('dashboard'));
});

test("a user cannot edit someone else's pregnancy", function () {
    $other = Pregnancy::factory()->create();
    $me = User::factory()->create();
    Pregnancy::factory()->for($me)->create();

    $this->actingAs($me)->put("/kehamilan/{$other->id}", [
        'source' => 'lmp',
        'date' => now()->subWeeks(8)->toDateString(),
    ])->assertForbidden();
});
