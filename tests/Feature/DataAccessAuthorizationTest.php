<?php

use App\Models\Appointment;
use App\Models\ContractionSession;
use App\Models\HealthLog;
use App\Models\KickSession;
use App\Models\Pregnancy;
use App\Models\User;

/*
| Users must only ever be able to read/change their own data.
| "$owner" owns the records; "$intruder" is another signed-in user with their own pregnancy.
*/

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->ownerPregnancy = Pregnancy::factory()->for($this->owner)->atWeek(24)->create();

    $this->intruder = User::factory()->create();
    $this->intruderPregnancy = Pregnancy::factory()->for($this->intruder)->atWeek(10)->create();
});

test('guests are redirected to login for every app route', function (string $method, string $uri) {
    $this->{$method}($uri)->assertRedirect('/login');
})->with([
    ['get', '/utama'], ['get', '/minggu'], ['get', '/temujanji'], ['get', '/profil'],
    ['post', '/temujanji'],
]);

describe('appointments', function () {
    beforeEach(fn () => $this->appointment = Appointment::factory()->for($this->ownerPregnancy)->create());

    test('another user cannot edit, complete or delete them', function () {
        $this->actingAs($this->intruder)->put("/temujanji/{$this->appointment->id}", [
            'title' => 'Diubah', 'type' => 'scan', 'datetime' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertForbidden();
        $this->actingAs($this->intruder)->patch("/temujanji/{$this->appointment->id}/selesai")->assertForbidden();
        $this->actingAs($this->intruder)->delete("/temujanji/{$this->appointment->id}")->assertForbidden();

        $fresh = $this->appointment->fresh();
        expect($fresh)->not->toBeNull()
            ->and($fresh->title)->toBe($this->appointment->title)
            ->and($fresh->completed_at)->toBeNull();
    });

    test("another user's list never contains them", function () {
        $this->actingAs($this->intruder)->get('/temujanji')->assertInertia(fn ($page) => $page
            ->has('upcoming', 0)->has('past', 0));
    });

    test('the owner can still manage them', function () {
        $this->actingAs($this->owner)->patch("/temujanji/{$this->appointment->id}/selesai")->assertRedirect();
        expect($this->appointment->fresh()->completed_at)->not->toBeNull();
    });
});

describe('health logs', function () {
    beforeEach(fn () => $this->log = HealthLog::factory()->for($this->ownerPregnancy)->create(['weight_kg' => 60]));

    test('another user cannot view, edit or delete them', function () {
        $this->actingAs($this->intruder)->get("/log/{$this->log->id}/ubah")->assertForbidden();
        $this->actingAs($this->intruder)->put("/log/{$this->log->id}", ['weight_kg' => 99])->assertForbidden();
        $this->actingAs($this->intruder)->delete("/log/{$this->log->id}")->assertForbidden();

        expect($this->log->fresh()->weight_kg)->toBe(60.0);
    });

    test("another user's list and chart data never contain them", function () {
        $this->actingAs($this->intruder)->get('/log')->assertInertia(fn ($page) => $page
            ->has('recent', 0)
            ->loadDeferredProps(fn ($p) => $p->has('series', 0)));
    });

    test('a new log is always written to the signed-in user\'s own pregnancy', function () {
        $this->actingAs($this->intruder)->post('/log', ['weight_kg' => 70, 'pregnancy_id' => $this->ownerPregnancy->id]);

        expect($this->ownerPregnancy->healthLogs()->count())->toBe(1) // only the factory one
            ->and($this->intruderPregnancy->healthLogs()->count())->toBe(1);
    });

    test('policy', function () {
        expect($this->owner->can('update', $this->log))->toBeTrue()
            ->and($this->intruder->can('update', $this->log))->toBeFalse();
    });
});

describe('kick and contraction sessions', function () {
    beforeEach(function () {
        $this->kick = KickSession::factory()->for($this->ownerPregnancy)->create();
        $this->contractionSession = ContractionSession::factory()->for($this->ownerPregnancy)->create();
    });

    test('another user cannot delete them', function () {
        $this->actingAs($this->intruder)->delete("/alat/sepakan/{$this->kick->id}")->assertForbidden();
        $this->actingAs($this->intruder)->delete("/alat/kontraksi/{$this->contractionSession->id}")->assertForbidden();

        $this->assertModelExists($this->kick);
        $this->assertModelExists($this->contractionSession);
    });

    test("another user's history never contains them", function () {
        $this->actingAs($this->intruder)->get('/alat/sepakan')->assertInertia(fn ($p) => $p->has('history', 0));
        $this->actingAs($this->intruder)->get('/alat/kontraksi')->assertInertia(fn ($p) => $p->has('history', 0));
        $this->actingAs($this->intruder)->get('/alat')->assertInertia(fn ($p) => $p->where('lastKick', null)->where('lastContraction', null));
    });

    test('syncing with a uuid that belongs to someone else creates my own separate record', function () {
        $this->actingAs($this->intruder)->postJson('/alat/sepakan', [
            'client_uuid' => $this->kick->client_uuid,
            'started_at' => now()->subHour()->toIso8601String(),
            'ended_at' => now()->toIso8601String(),
            'kick_timestamps' => [now()->subMinutes(30)->toIso8601String()],
        ])->assertCreated();

        expect($this->intruderPregnancy->kickSessions()->count())->toBe(1)
            ->and($this->ownerPregnancy->kickSessions()->count())->toBe(1);
    });

    test('policies', function () {
        expect($this->owner->can('delete', $this->kick))->toBeTrue()
            ->and($this->intruder->can('delete', $this->kick))->toBeFalse()
            ->and($this->intruder->can('delete', $this->contractionSession))->toBeFalse();
    });
});

describe('pregnancies', function () {
    test('another user cannot change or end my pregnancy', function () {
        $this->actingAs($this->intruder)->put("/kehamilan/{$this->ownerPregnancy->id}", [
            'source' => 'lmp', 'date' => now()->subWeeks(5)->toDateString(),
        ])->assertForbidden();
        $this->actingAs($this->intruder)->post("/kehamilan/{$this->ownerPregnancy->id}/bersalin")->assertForbidden();

        expect($this->ownerPregnancy->fresh()->status)->toBe(Pregnancy::STATUS_ACTIVE);
    });

    test('the dashboard and shared props only expose my own pregnancy', function () {
        $this->actingAs($this->intruder)->get('/utama')->assertInertia(fn ($page) => $page
            ->where('pregnancy.id', $this->intruderPregnancy->id)
            ->where('pregnancy.weeks', 10));
    });
});

test('policies compare ownership through the pregnancy', function () {
    $a = Appointment::factory()->for($this->ownerPregnancy)->create();

    expect($this->owner->can('update', $a))->toBeTrue()
        ->and($this->intruder->can('update', $a))->toBeFalse()
        ->and($this->intruder->can('delete', $a))->toBeFalse()
        ->and($this->intruder->can('view', $a))->toBeFalse()
        ->and($this->owner->can('update', $this->ownerPregnancy))->toBeTrue()
        ->and($this->intruder->can('update', $this->ownerPregnancy))->toBeFalse();
});
