<?php

use App\Models\Pregnancy;
use App\Models\User;
use App\Models\WeeklyContent;
use Database\Seeders\WeeklyContentSeeder;

beforeEach(function () {
    $this->seed(WeeklyContentSeeder::class);
    $this->user = User::factory()->create();
});

test('seeder provides complete Bahasa Melayu content for weeks 4 to 42', function () {
    expect(WeeklyContent::count())->toBe(39)
        ->and(WeeklyContent::min('week'))->toBe(4)
        ->and(WeeklyContent::max('week'))->toBe(42);

    WeeklyContent::all()->each(function (WeeklyContent $c) {
        expect($c->baby_size_fruit)->not->toBeEmpty()
            ->and($c->baby_size_emoji)->not->toBeEmpty()
            ->and($c->length_cm)->toBeGreaterThan(0)
            ->and($c->weight_g)->toBeGreaterThan(0)
            ->and(strlen($c->baby_development))->toBeGreaterThan(40)
            ->and(strlen($c->mother_changes))->toBeGreaterThan(40)
            ->and(strlen($c->tips))->toBeGreaterThan(40);
    });
});

test('seeder is idempotent', function () {
    $this->seed(WeeklyContentSeeder::class);

    expect(WeeklyContent::count())->toBe(39);
});

test('week 24 is the corn from the spec', function () {
    $w = WeeklyContent::where('week', 24)->first();

    expect($w->baby_size_fruit)->toBe('jagung')->and($w->baby_size_emoji)->toBe('🌽');
});

test('weeks page opens on the current week by default', function () {
    Pregnancy::factory()->for($this->user)->atWeek(24, 3)->create();

    $this->actingAs($this->user)->get('/minggu')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Weeks/Index')
        ->where('currentWeek', 24)
        ->where('initialWeek', 24)
        ->missing('weeks') // deferred
        ->loadDeferredProps(fn ($p) => $p->has('weeks', 39))
    );
});

test('a specific week can be requested and is clamped to 4–42', function (string $path, int $expected) {
    Pregnancy::factory()->for($this->user)->atWeek(24, 3)->create();

    $this->actingAs($this->user)->get($path)->assertInertia(fn ($page) => $page->where('initialWeek', $expected));
})->with([
    ['/minggu/30', 30],
    ['/minggu/2', 4],
    ['/minggu/60', 42],
]);

test('early pregnancy (before week 4) shows week 4 content', function () {
    Pregnancy::factory()->for($this->user)->atWeek(2, 1)->create();

    $this->actingAs($this->user)->get('/minggu')->assertInertia(fn ($page) => $page->where('initialWeek', 4));
});

test('dashboard shows the baby size for the current week', function () {
    Pregnancy::factory()->for($this->user)->atWeek(24, 3)->create();

    $this->actingAs($this->user)->get('/utama')->assertInertia(fn ($page) => $page
        ->where('babySize.fruit', 'jagung')
        ->where('babySize.emoji', '🌽')
    );
});

test('weekly content requires login and an active pregnancy', function () {
    $this->get('/minggu')->assertRedirect('/login');

    $this->actingAs($this->user)->get('/minggu')->assertRedirect(route('onboarding.show'));
});
