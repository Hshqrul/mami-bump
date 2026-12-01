<?php

use App\Models\Contraction;
use App\Models\ContractionSession;
use App\Models\KickSession;
use App\Models\Pregnancy;
use App\Models\User;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->pregnancy = Pregnancy::factory()->for($this->user)->atWeek(32)->create();
    $this->t0 = now()->subHours(3)->startOfMinute();
});

function kickPayload($t0, int $kicks, int $minutes, ?string $uuid = null): array
{
    return [
        'client_uuid' => $uuid ?? (string) Str::uuid(),
        'started_at' => $t0->toIso8601String(),
        'ended_at' => $t0->copy()->addMinutes($minutes)->toIso8601String(),
        'kick_timestamps' => collect(range(1, $kicks))->map(fn ($i) => $t0->copy()->addSeconds($i * 60)->toIso8601String())->all(),
    ];
}

describe('kick sessions', function () {
    test('the tools pages render', function () {
        $this->actingAs($this->user)->get('/alat')->assertOk()->assertInertia(fn ($p) => $p->component('Tools/Index'));
        $this->actingAs($this->user)->get('/alat/sepakan')->assertOk()->assertInertia(fn ($p) => $p->component('Tools/Kicks'));
        $this->actingAs($this->user)->get('/alat/kontraksi')->assertOk()->assertInertia(fn ($p) => $p->component('Tools/Contractions'));
    });

    test('10 kicks reach the target', function () {
        $this->actingAs($this->user)->postJson('/alat/sepakan', kickPayload($this->t0, 10, 25))
            ->assertCreated()->assertJson(['kick_count' => 10, 'outcome' => 'target_reached', 'duplicate' => false]);
    });

    test('fewer than 10 kicks in a full 2 hours is a red flag', function () {
        $this->actingAs($this->user)->postJson('/alat/sepakan', kickPayload($this->t0, 6, 120))
            ->assertCreated()->assertJson(['kick_count' => 6, 'outcome' => 'red_flag']);
    });

    test('stopping early with fewer kicks is merely incomplete', function () {
        $this->actingAs($this->user)->postJson('/alat/sepakan', kickPayload($this->t0, 4, 45))
            ->assertCreated()->assertJson(['outcome' => 'incomplete']);
    });

    test('red flag boundary: 119 minutes is not yet red, 120 is', function () {
        $a = $this->actingAs($this->user)->postJson('/alat/sepakan', kickPayload($this->t0, 9, 119))->json('outcome');
        $b = $this->actingAs($this->user)->postJson('/alat/sepakan', kickPayload($this->t0, 9, 120))->json('outcome');

        expect($a)->toBe('incomplete')->and($b)->toBe('red_flag');
    });

    test('syncing the same offline session twice stores it once (idempotent)', function () {
        $payload = kickPayload($this->t0, 10, 20);

        $this->actingAs($this->user)->postJson('/alat/sepakan', $payload)->assertCreated();
        $this->actingAs($this->user)->postJson('/alat/sepakan', $payload)->assertOk()->assertJson(['duplicate' => true]);

        expect(KickSession::count())->toBe(1);
    });

    test('invalid sync payloads are rejected', function (array $override, string $field) {
        $this->actingAs($this->user)->postJson('/alat/sepakan', array_merge(kickPayload($this->t0, 3, 20), $override))
            ->assertUnprocessable()->assertJsonValidationErrors($field);
    })->with([
        'no uuid' => [['client_uuid' => null], 'client_uuid'],
        'bad uuid' => [['client_uuid' => 'abc'], 'client_uuid'],
        'ends before start' => [['ended_at' => '2000-01-01T00:00:00Z'], 'ended_at'],
        'bad timestamp' => [['kick_timestamps' => ['nope']], 'kick_timestamps.0'],
    ]);

    test('history lists my sessions, newest first', function () {
        KickSession::factory()->for($this->pregnancy)->create(['started_at' => now()->subDays(2), 'ended_at' => now()->subDays(2)->addMinutes(20)]);
        $newest = KickSession::factory()->for($this->pregnancy)->create(['started_at' => now()->subDay(), 'ended_at' => now()->subDay()->addMinutes(20)]);

        $this->actingAs($this->user)->get('/alat/sepakan')->assertInertia(fn ($p) => $p
            ->has('history', 2)->where('history.0.id', $newest->id));
    });

    test('a session can be deleted', function () {
        $s = KickSession::factory()->for($this->pregnancy)->create();

        $this->actingAs($this->user)->delete("/alat/sepakan/{$s->id}")->assertRedirect();
        $this->assertModelMissing($s);
    });
});

describe('contraction sessions', function () {
    function contractionPayload($t0, int $n, int $interval, int $duration): array
    {
        return [
            'client_uuid' => (string) Str::uuid(),
            'started_at' => $t0->toIso8601String(),
            'ended_at' => $t0->copy()->addSeconds(($n - 1) * $interval + $duration)->toIso8601String(),
            'contractions' => collect(range(0, $n - 1))->map(fn ($i) => [
                'started_at' => $t0->copy()->addSeconds($i * $interval)->toIso8601String(),
                'ended_at' => $t0->copy()->addSeconds($i * $interval + $duration)->toIso8601String(),
            ])->all(),
        ];
    }

    test('a 5-1-1 session is saved and flagged', function () {
        $this->actingAs($this->user)->postJson('/alat/kontraksi', contractionPayload($this->t0, 13, 300, 60))
            ->assertCreated()
            ->assertJson(['contraction_count' => 13, 'pattern_511' => true, 'average_interval_seconds' => 300, 'average_duration_seconds' => 60]);

        expect(ContractionSession::count())->toBe(1)->and(Contraction::count())->toBe(13);
    });

    test('an irregular session is saved without the flag', function () {
        $this->actingAs($this->user)->postJson('/alat/kontraksi', contractionPayload($this->t0, 6, 600, 40))
            ->assertCreated()->assertJson(['pattern_511' => false]);
    });

    test('re-sending a queued session does not duplicate it', function () {
        $payload = contractionPayload($this->t0, 5, 300, 60);

        $this->actingAs($this->user)->postJson('/alat/kontraksi', $payload)->assertCreated();
        $this->actingAs($this->user)->postJson('/alat/kontraksi', $payload)->assertOk()->assertJson(['duplicate' => true]);

        expect(ContractionSession::count())->toBe(1)->and(Contraction::count())->toBe(5);
    });

    test('invalid payloads are rejected', function () {
        $bad = contractionPayload($this->t0, 3, 300, 60);
        $bad['contractions'][1]['ended_at'] = $this->t0->copy()->subDay()->toIso8601String();

        $this->actingAs($this->user)->postJson('/alat/kontraksi', $bad)->assertUnprocessable()->assertJsonValidationErrors('contractions.1.ended_at');
    });

    test('a session can be deleted together with its contractions', function () {
        $this->actingAs($this->user)->postJson('/alat/kontraksi', contractionPayload($this->t0, 3, 300, 60));
        $s = ContractionSession::first();

        $this->actingAs($this->user)->delete("/alat/kontraksi/{$s->id}")->assertRedirect();

        expect(ContractionSession::count())->toBe(0)->and(Contraction::count())->toBe(0);
    });
});
