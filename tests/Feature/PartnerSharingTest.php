<?php

use App\Models\Appointment;
use App\Models\HealthLog;
use App\Models\KickSession;
use App\Models\Pregnancy;
use App\Models\PregnancyShare;
use App\Models\User;
use App\Notifications\AppointmentReminder;
use App\Notifications\PartnerAlert;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/*
| Husband/partner access. The mother owns the pregnancy; an invited partner can follow it and
| add/edit appointments. Health logs are shared only when the mother switches that on.
*/

beforeEach(function () {
    $this->mother = User::factory()->create(['name' => 'Aisyah Rahman']);
    $this->pregnancy = Pregnancy::factory()->for($this->mother)->atWeek(30)->create(['baby_nickname' => 'Si Kecil']);
    $this->husband = User::factory()->create(['name' => 'Hafiz Ahmad']);
    $this->share = PregnancyShare::factory()->create(['pregnancy_id' => $this->pregnancy->id, 'partner_user_id' => $this->husband->id]);
});

function sharedKickPayload(int $kicks, int $minutes): array
{
    $start = now()->subHours(3)->startOfMinute();

    return [
        'client_uuid' => (string) Str::uuid(),
        'started_at' => $start->toIso8601String(),
        'ended_at' => $start->copy()->addMinutes($minutes)->toIso8601String(),
        'kick_timestamps' => collect(range(1, $kicks))->map(fn ($i) => $start->copy()->addSeconds($i * 60)->toIso8601String())->all(),
    ];
}

function sharedContractionPayload(int $count, int $intervalSeconds, int $durationSeconds): array
{
    $start = now()->subHours(3)->startOfMinute();

    return [
        'client_uuid' => (string) Str::uuid(),
        'started_at' => $start->toIso8601String(),
        'ended_at' => $start->copy()->addSeconds(($count - 1) * $intervalSeconds + $durationSeconds)->toIso8601String(),
        'contractions' => collect(range(0, $count - 1))->map(fn ($i) => [
            'started_at' => $start->copy()->addSeconds($i * $intervalSeconds)->toIso8601String(),
            'ended_at' => $start->copy()->addSeconds($i * $intervalSeconds + $durationSeconds)->toIso8601String(),
        ])->all(),
    ];
}

describe('inviting a partner', function () {
    test('the mother creates a single-use invitation and only its hash is stored', function () {
        $response = $this->actingAs($this->mother)->post('/pasangan', ['label' => 'Abang'])->assertRedirect();

        $link = session('invite_link');
        expect($link)->toStartWith(url('/jemputan/'));

        $token = Str::afterLast($link, '/');
        $share = PregnancyShare::pending()->first();

        expect($share->label)->toBe('Abang')
            ->and($share->invite_token_hash)->toBe(hash('sha256', $token))
            ->and($share->invite_expires_at->isFuture())->toBeTrue()
            ->and($share->can_view_health)->toBeFalse();
        $this->assertDatabaseMissing('pregnancy_shares', ['invite_token_hash' => $token]);
    });

    test('the link is shown once on the page right after creating it', function () {
        $this->actingAs($this->mother)->post('/pasangan', ['label' => 'Abang']);

        $link = $this->actingAs($this->mother)->get('/pasangan')->assertInertia(fn ($page) => $page
            ->where('inviteLink', fn ($value) => str_starts_with($value, url('/jemputan/'))))
            ->inertiaProps('inviteLink');

        expect($link)->toBeString();

        // It is not repeated on the next visit.
        $this->actingAs($this->mother)->get('/pasangan')->assertInertia(fn ($page) => $page->where('inviteLink', null));
    });

    test('a pregnancy can have at most three shares or pending invitations', function () {
        PregnancyShare::factory()->count(2)->pending()->sequence(
            ['invite_token_hash' => hash('sha256', 'a')],
            ['invite_token_hash' => hash('sha256', 'b')],
        )->create(['pregnancy_id' => $this->pregnancy->id]);

        $this->actingAs($this->mother)->post('/pasangan', [])->assertSessionHas('error');

        expect($this->pregnancy->shares()->count())->toBe(3);
    });

    test('the management page lists partners without exposing tokens', function () {
        PregnancyShare::factory()->pending('rahsia-token')->create(['pregnancy_id' => $this->pregnancy->id]);

        $this->actingAs($this->mother)->get('/pasangan')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Partner/Index')
            ->has('shares', 2)
            ->where('shares.0.partner_name', 'Hafiz Ahmad'))
            ->assertDontSee('rahsia-token');
    });
});

describe('accepting an invitation', function () {
    beforeEach(function () {
        $this->pending = PregnancyShare::factory()->pending('valid-token')->create(['pregnancy_id' => $this->pregnancy->id, 'label' => 'Abang']);
        $this->newcomer = User::factory()->create(['name' => 'Zul Karim']);
    });

    test('a guest is sent to register and brought back to the link afterwards', function () {
        $this->get('/jemputan/valid-token')->assertRedirect(route('register'));
        expect(session('url.intended'))->toBe(url('/jemputan/valid-token'));
    });

    test('a user without a pregnancy sees the invitation', function () {
        $this->actingAs($this->newcomer)->get('/jemputan/valid-token')->assertInertia(fn ($page) => $page
            ->component('Invitation/Show')
            ->where('state', 'ready')
            ->where('ownerName', 'Aisyah')
            ->where('label', 'Abang'));
    });

    test('accepting activates the share and burns the token', function () {
        $this->actingAs($this->newcomer)->post('/jemputan/valid-token/terima')->assertRedirect(route('dashboard'));

        $share = $this->pending->fresh();
        expect($share->status)->toBe(PregnancyShare::STATUS_ACTIVE)
            ->and($share->partner_user_id)->toBe($this->newcomer->id)
            ->and($share->accepted_at)->not->toBeNull()
            ->and($share->invite_token_hash)->toBeNull()
            ->and($share->can_view_health)->toBeFalse();

        $this->actingAs(User::factory()->create())->get('/jemputan/valid-token')->assertInertia(fn ($page) => $page->where('state', 'invalid'));
    });

    test('an invitation can only be accepted once', function () {
        $this->actingAs($this->newcomer)->post('/jemputan/valid-token/terima');
        $second = User::factory()->create();

        $this->actingAs($second)->post('/jemputan/valid-token/terima')->assertRedirect(route('partner.invitation.show', 'valid-token'));

        expect($this->pending->fresh()->partner_user_id)->toBe($this->newcomer->id);
    });

    test('links that cannot be used show why', function (string $case, string $expectedState) {
        $viewer = $this->newcomer;
        $token = 'valid-token';

        match ($case) {
            'unknown' => $token = 'does-not-exist',
            'expired' => $this->pending->update(['invite_expires_at' => now()->subMinute()]),
            'own' => $viewer = $this->mother,
            'busy' => Pregnancy::factory()->for($viewer)->create(),
        };

        $this->actingAs($viewer)->get("/jemputan/{$token}")->assertInertia(fn ($page) => $page->where('state', $expectedState)->where('token', null));
        $this->actingAs($viewer)->post("/jemputan/{$token}/terima");

        expect($this->pending->fresh()->status)->toBe(PregnancyShare::STATUS_PENDING);
    })->with([
        'unknown token' => ['unknown', 'invalid'],
        'expired' => ['expired', 'expired'],
        'own invitation' => ['own', 'own'],
        'already has a pregnancy' => ['busy', 'busy'],
    ]);

    test('the invitation links are throttled', function () {
        foreach (range(1, 20) as $i) {
            $this->actingAs($this->newcomer)->get('/jemputan/nope-'.$i)->assertOk();
        }

        $this->actingAs($this->newcomer)->get('/jemputan/nope-21')->assertTooManyRequests();
    });
});

describe('managing partners', function () {
    test('the mother decides whether health logs are shared', function () {
        $this->actingAs($this->mother)->patch("/pasangan/{$this->share->id}", ['can_view_health' => true])->assertRedirect();
        expect($this->share->fresh()->can_view_health)->toBeTrue();

        $this->actingAs($this->mother)->patch("/pasangan/{$this->share->id}", ['can_view_health' => false]);
        expect($this->share->fresh()->can_view_health)->toBeFalse();
    });

    test('the mother decides whether the partner is told when a kick session is completed, independently of health sharing', function () {
        expect($this->share->fresh()->notify_kick_sessions)->toBeFalse();

        $this->actingAs($this->mother)->patch("/pasangan/{$this->share->id}", ['notify_kick_sessions' => true])->assertRedirect();
        expect($this->share->fresh())->notify_kick_sessions->toBeTrue()->can_view_health->toBeFalse();

        $this->actingAs($this->mother)->patch("/pasangan/{$this->share->id}", ['can_view_health' => true]);
        expect($this->share->fresh())->notify_kick_sessions->toBeTrue()->can_view_health->toBeTrue();

        $this->actingAs($this->mother)->patch("/pasangan/{$this->share->id}", ['notify_kick_sessions' => false]);
        expect($this->share->fresh())->notify_kick_sessions->toBeFalse()->can_view_health->toBeTrue();
    });

    test('a switch change must say which setting it changes', function () {
        $this->actingAs($this->mother)->patch("/pasangan/{$this->share->id}", [])
            ->assertSessionHasErrors(['can_view_health', 'notify_kick_sessions']);
    });

    test('the partner and strangers cannot change sharing or manage partners', function () {
        $stranger = User::factory()->create();
        Pregnancy::factory()->for($stranger)->create();

        $this->actingAs($this->husband)->patch("/pasangan/{$this->share->id}", ['can_view_health' => true])->assertForbidden();
        $this->actingAs($this->husband)->patch("/pasangan/{$this->share->id}", ['notify_kick_sessions' => true])->assertForbidden();
        $this->actingAs($stranger)->patch("/pasangan/{$this->share->id}", ['can_view_health' => true])->assertForbidden();
        $this->actingAs($stranger)->patch("/pasangan/{$this->share->id}", ['notify_kick_sessions' => true])->assertForbidden();
        $this->actingAs($stranger)->delete("/pasangan/{$this->share->id}")->assertForbidden();
        $this->actingAs($this->husband)->get('/pasangan')->assertForbidden();
        $this->actingAs($this->husband)->post('/pasangan', [])->assertForbidden();

        expect($this->share->fresh())->can_view_health->toBeFalse()->notify_kick_sessions->toBeFalse();
    });

    test('the mother can revoke access and the husband then loses everything', function () {
        $this->actingAs($this->mother)->delete("/pasangan/{$this->share->id}")->assertRedirect();

        $this->assertModelMissing($this->share);
        $this->actingAs($this->husband->fresh())->get('/utama')->assertRedirect(route('onboarding.show'));
    });

    test('a partner can leave', function () {
        $this->actingAs($this->husband)->delete("/pasangan/{$this->share->id}")->assertRedirect(route('onboarding.show'));

        $this->assertModelMissing($this->share);
        $this->assertModelExists($this->pregnancy);
    });

    test('access ends when the pregnancy is marked delivered', function () {
        $this->pregnancy->update(['status' => Pregnancy::STATUS_DELIVERED]);

        $this->actingAs($this->husband->fresh())->get('/utama')->assertRedirect(route('onboarding.show'));
    });
});

describe('what a partner can see and do', function () {
    test('the dashboard shows the mother\'s pregnancy with the partner role', function () {
        $this->actingAs($this->husband)->get('/utama')->assertOk()->assertInertia(fn ($page) => $page
            ->where('pregnancy.id', $this->pregnancy->id)
            ->where('pregnancy.weeks', 30)
            ->where('sharing.role', 'partner')
            ->where('sharing.ownerName', 'Aisyah')
            ->where('sharing.canHealth', false));
    });

    test('week information is available', function () {
        $this->actingAs($this->husband)->get('/minggu')->assertOk();
    });

    test('appointments: sees hers, adds new ones, edits and completes hers, deletes only his own', function () {
        $hers = Appointment::factory()->for($this->pregnancy)->create(['title' => 'Antenatal Aisyah', 'created_by' => $this->mother->id]);

        $this->actingAs($this->husband)->get('/temujanji')->assertInertia(fn ($page) => $page
            ->where('upcoming.0.title', 'Antenatal Aisyah')
            ->where('upcoming.0.added_by', null)
            ->where('upcoming.0.can_delete', false));

        $this->actingAs($this->husband)->post('/temujanji', [
            'title' => 'Hantar ke klinik', 'type' => 'klinik_kesihatan', 'datetime' => now()->addDays(2)->format('Y-m-d\T09:00'),
        ])->assertSessionHasNoErrors();

        $mine = Appointment::where('title', 'Hantar ke klinik')->firstOrFail();
        expect($mine->pregnancy_id)->toBe($this->pregnancy->id)->and($mine->created_by)->toBe($this->husband->id);

        $this->actingAs($this->husband)->get('/temujanji')->assertInertia(fn ($page) => $page
            ->where('upcoming.0.added_by', 'Hafiz')
            ->where('upcoming.0.can_delete', true));

        $this->actingAs($this->husband)->put("/temujanji/{$hers->id}", [
            'title' => 'Antenatal (masa dikemas kini)', 'type' => 'klinik_kesihatan', 'datetime' => now()->addDays(5)->format('Y-m-d\T10:00'),
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->husband)->patch("/temujanji/{$hers->id}/selesai");
        expect($hers->fresh()->title)->toBe('Antenatal (masa dikemas kini)')->and($hers->fresh()->completed_at)->not->toBeNull();

        $this->actingAs($this->husband)->delete("/temujanji/{$hers->id}")->assertForbidden();
        $this->actingAs($this->husband)->delete("/temujanji/{$mine->id}")->assertRedirect();
        $this->assertModelExists($hers);
        $this->assertModelMissing($mine);
    });

    test('health logs stay private until the mother shares them', function () {
        $log = HealthLog::factory()->for($this->pregnancy)->create(['notes' => 'rahsia ibu']);

        $this->actingAs($this->husband)->get('/log')->assertForbidden();
        $this->actingAs($this->husband)->get('/log/baru')->assertForbidden();
        $this->actingAs($this->husband)->get("/log/{$log->id}/ubah")->assertForbidden();
        $this->actingAs($this->husband)->post('/log', ['weight_kg' => 70])->assertForbidden();
        $this->actingAs($this->husband)->put("/log/{$log->id}", ['weight_kg' => 99])->assertForbidden();

        expect(HealthLog::count())->toBe(1)->and($log->fresh()->weight_kg)->not->toBe(99.0);
    });

    test('with health sharing on the partner can view and add logs, and delete only his own', function () {
        $this->share->update(['can_view_health' => true]);
        $hers = HealthLog::factory()->for($this->pregnancy)->create(['weight_kg' => 64]);

        $this->actingAs($this->husband)->get('/log')->assertOk()->assertInertia(fn ($page) => $page->has('recent', 1)->where('sharing.canHealth', true));

        $this->actingAs($this->husband)->post('/log', ['systolic' => 120, 'diastolic' => 80, 'notes' => 'dari suami'])->assertRedirect('/log');
        $mine = HealthLog::where('notes', 'dari suami')->firstOrFail();
        expect($mine->pregnancy_id)->toBe($this->pregnancy->id)->and($mine->created_by)->toBe($this->husband->id);

        $this->actingAs($this->husband)->delete("/log/{$hers->id}")->assertForbidden();
        $this->actingAs($this->husband)->delete("/log/{$mine->id}")->assertRedirect('/log');
        $this->assertModelExists($hers);
    });

    test('kick and contraction history is read-only', function () {
        $session = KickSession::factory()->for($this->pregnancy)->create();

        $this->actingAs($this->husband)->get('/alat/sepakan')->assertInertia(fn ($page) => $page->has('history', 1)->where('canRecord', false));
        $this->actingAs($this->husband)->get('/alat/kontraksi')->assertInertia(fn ($page) => $page->where('canRecord', false));
        $this->actingAs($this->mother)->get('/alat/sepakan')->assertInertia(fn ($page) => $page->where('canRecord', true));

        $this->actingAs($this->husband)->postJson('/alat/sepakan', sharedKickPayload(5, 30))->assertForbidden();
        $this->actingAs($this->husband)->postJson('/alat/kontraksi', sharedContractionPayload(3, 300, 60))->assertForbidden();
        $this->actingAs($this->husband)->delete("/alat/sepakan/{$session->id}")->assertForbidden();

        expect(KickSession::count())->toBe(1);
    });

    test('the pregnancy itself stays under the mother\'s control', function () {
        $this->actingAs($this->husband)->put("/kehamilan/{$this->pregnancy->id}", ['source' => 'lmp', 'date' => now()->subWeeks(8)->toDateString()])->assertForbidden();
        $this->actingAs($this->husband)->post("/kehamilan/{$this->pregnancy->id}/bersalin")->assertForbidden();

        expect($this->pregnancy->fresh()->status)->toBe(Pregnancy::STATUS_ACTIVE);
    });

    test('a partner never sees another mother\'s data', function () {
        $otherMother = User::factory()->create();
        $otherPregnancy = Pregnancy::factory()->for($otherMother)->atWeek(10)->create();
        $secret = Appointment::factory()->for($otherPregnancy)->create(['title' => 'Rahsia lain']);
        $secretLog = HealthLog::factory()->for($otherPregnancy)->create();

        $this->share->update(['can_view_health' => true]);

        $this->actingAs($this->husband)->put("/temujanji/{$secret->id}", ['title' => 'x', 'type' => 'scan', 'datetime' => now()->addDay()->format('Y-m-d\TH:i')])->assertForbidden();
        $this->actingAs($this->husband)->get("/log/{$secretLog->id}/ubah")->assertForbidden();
        $this->actingAs($this->husband)->get('/temujanji')->assertInertia(fn ($page) => $page->has('upcoming', 0));
    });
});

describe('authorization matrix', function () {
    test('abilities per role', function (string $role, string $ability, bool $allowed) {
        $user = match ($role) {
            'mother' => $this->mother,
            'partner' => $this->husband,
            'partner with health' => tap($this->husband, fn () => $this->share->update(['can_view_health' => true])),
            'stranger' => User::factory()->create(),
        };

        expect($user->can($ability, $this->pregnancy))->toBe($allowed);
    })->with(function () {
        $matrix = [
            'mother' => ['access' => true, 'useHealthLog' => true, 'recordSessions' => true, 'manageSharing' => true],
            'partner' => ['access' => true, 'useHealthLog' => false, 'recordSessions' => false, 'manageSharing' => false],
            'partner with health' => ['access' => true, 'useHealthLog' => true, 'recordSessions' => false, 'manageSharing' => false],
            'stranger' => ['access' => false, 'useHealthLog' => false, 'recordSessions' => false, 'manageSharing' => false],
        ];

        foreach ($matrix as $role => $abilities) {
            foreach ($abilities as $ability => $allowed) {
                yield "{$role} / {$ability}" => [$role, $ability, $allowed];
            }
        }
    });
});

describe('alerts for the partner', function () {
    beforeEach(fn () => Notification::fake());

    test('a kick red flag from the mother notifies the partner', function () {
        $this->actingAs($this->mother)->postJson('/alat/sepakan', sharedKickPayload(6, 120))->assertCreated();

        Notification::assertSentTo($this->husband, PartnerAlert::class, fn (PartnerAlert $n) => $n->kind === PartnerAlert::KICK_RED_FLAG && $n->motherName === 'Aisyah');
        Notification::assertNotSentTo($this->mother, PartnerAlert::class);
    });

    test('a normal kick session or an incomplete one does not', function () {
        $this->actingAs($this->mother)->postJson('/alat/sepakan', sharedKickPayload(10, 25));
        $this->actingAs($this->mother)->postJson('/alat/sepakan', sharedKickPayload(4, 30));

        Notification::assertNothingSent();
    });

    test('a completed kick session is announced only to partners who were switched on', function () {
        $quietPartner = User::factory()->create();
        PregnancyShare::factory()->create(['pregnancy_id' => $this->pregnancy->id, 'partner_user_id' => $quietPartner->id]);
        $this->share->update(['notify_kick_sessions' => true]);

        $this->actingAs($this->mother)->postJson('/alat/sepakan', sharedKickPayload(10, 25))->assertCreated();

        Notification::assertSentTo($this->husband, PartnerAlert::class, fn (PartnerAlert $n) => $n->kind === PartnerAlert::KICK_COMPLETED
            && $n->details['count'] === 10 && $n->details['minutes'] === 25);
        Notification::assertNotSentTo($quietPartner, PartnerAlert::class);
        Notification::assertNotSentTo($this->mother, PartnerAlert::class);
    });

    test('a session recorded offline is reported when saved, even for a single kick', function () {
        $this->share->update(['notify_kick_sessions' => true]);

        $this->actingAs($this->mother)->postJson('/alat/sepakan', sharedKickPayload(1, 3))->assertCreated();

        Notification::assertSentTo($this->husband, PartnerAlert::class, fn (PartnerAlert $n) => $n->kind === PartnerAlert::KICK_COMPLETED && $n->details['count'] === 1);
    });

    test('with the switch off a saved session of any size is not announced', function () {
        $this->actingAs($this->mother)->postJson('/alat/sepakan', sharedKickPayload(1, 3));
        $this->actingAs($this->mother)->postJson('/alat/sepakan', sharedKickPayload(10, 25));

        Notification::assertNothingSent();
    });

    test('a red flag stays the urgent alert even with the switch on', function () {
        $this->share->update(['notify_kick_sessions' => true]);

        $this->actingAs($this->mother)->postJson('/alat/sepakan', sharedKickPayload(6, 120));

        Notification::assertSentToTimes($this->husband, PartnerAlert::class, 1);
        Notification::assertSentTo($this->husband, PartnerAlert::class, fn (PartnerAlert $n) => $n->kind === PartnerAlert::KICK_RED_FLAG);
    });

    describe('live kicks', function () {
        beforeEach(function () {
            $this->share->update(['notify_kick_sessions' => true]);
            $this->sessionUuid = (string) Str::uuid();
        });

        test('every kick the mother taps while online reaches a partner who switched it on', function () {
            $quietPartner = User::factory()->create();
            PregnancyShare::factory()->create(['pregnancy_id' => $this->pregnancy->id, 'partner_user_id' => $quietPartner->id]);

            $this->actingAs($this->mother)->postJson('/alat/sepakan/ping', ['client_uuid' => $this->sessionUuid, 'count' => 1])->assertNoContent();
            $this->actingAs($this->mother)->postJson('/alat/sepakan/ping', ['client_uuid' => $this->sessionUuid, 'count' => 2])->assertNoContent();

            Notification::assertSentToTimes($this->husband, PartnerAlert::class, 2);
            Notification::assertSentTo($this->husband, PartnerAlert::class, fn (PartnerAlert $n) => $n->kind === PartnerAlert::KICK_LIVE && $n->details['count'] === 2);
            Notification::assertNotSentTo($quietPartner, PartnerAlert::class);
            Notification::assertNotSentTo($this->mother, PartnerAlert::class);
        });

        test('nothing is sent while the switch is off', function () {
            $this->share->update(['notify_kick_sessions' => false]);

            $this->actingAs($this->mother)->postJson('/alat/sepakan/ping', ['client_uuid' => $this->sessionUuid, 'count' => 1])->assertNoContent();

            Notification::assertNothingSent();
        });

        test('a retried ping for the same kick is announced once', function () {
            $payload = ['client_uuid' => $this->sessionUuid, 'count' => 3];

            $this->actingAs($this->mother)->postJson('/alat/sepakan/ping', $payload);
            $this->actingAs($this->mother)->postJson('/alat/sepakan/ping', $payload);

            Notification::assertSentToTimes($this->husband, PartnerAlert::class, 1);
        });

        test('saving a session that was followed live adds a summary only when the target is reached', function () {
            $incomplete = sharedKickPayload(3, 10);
            $reached = sharedKickPayload(10, 25);

            foreach ([$incomplete, $reached] as $payload) {
                $this->actingAs($this->mother)->postJson('/alat/sepakan/ping', ['client_uuid' => $payload['client_uuid'], 'count' => 1]);
            }
            Notification::assertSentToTimes($this->husband, PartnerAlert::class, 2); // the two live pings

            $this->actingAs($this->mother)->postJson('/alat/sepakan', $incomplete)->assertCreated();
            Notification::assertSentToTimes($this->husband, PartnerAlert::class, 2); // no repeat for the 3-kick session

            $this->actingAs($this->mother)->postJson('/alat/sepakan', $reached)->assertCreated();
            Notification::assertSentToTimes($this->husband, PartnerAlert::class, 3);
            Notification::assertSentTo($this->husband, PartnerAlert::class, fn (PartnerAlert $n) => $n->kind === PartnerAlert::KICK_COMPLETED && $n->details['count'] === 10);
        });

        test('only the mother can send them and the input is validated', function (array $payload, int $status) {
            $this->actingAs($this->mother)->postJson('/alat/sepakan/ping', $payload)->assertStatus($status);
        })->with([
            'bad uuid' => [['client_uuid' => 'nope', 'count' => 1], 422],
            'zero kicks' => [['client_uuid' => '3f1c6f1e-6d4f-4d0a-9d55-6a6f2f3f1c11', 'count' => 0], 422],
            'absurd count' => [['client_uuid' => '3f1c6f1e-6d4f-4d0a-9d55-6a6f2f3f1c11', 'count' => 9999], 422],
            'missing fields' => [[], 422],
        ]);

        test('a partner or a guest cannot ping', function () {
            $payload = ['client_uuid' => $this->sessionUuid, 'count' => 1];

            $this->actingAs($this->husband)->postJson('/alat/sepakan/ping', $payload)->assertForbidden();
            auth()->logout();
            $this->postJson('/alat/sepakan/ping', $payload)->assertUnauthorized();

            Notification::assertNothingSent();
        });
    });

    test('re-syncing a completed session does not announce it twice', function () {
        $this->share->update(['notify_kick_sessions' => true]);
        $payload = sharedKickPayload(10, 25);

        $this->actingAs($this->mother)->postJson('/alat/sepakan', $payload);
        $this->actingAs($this->mother)->postJson('/alat/sepakan', $payload);

        Notification::assertSentToTimes($this->husband, PartnerAlert::class, 1);
    });

    test('kick pushes are calm updates that replace each other, unlike the urgent alerts', function () {
        $push = fn (string $kind, array $details = []) => (new PartnerAlert($kind, 'Aisyah', $details))->toWebPush($this->husband, new PartnerAlert($kind, 'Aisyah'))->toArray();

        $live = $push(PartnerAlert::KICK_LIVE, ['count' => 4]);
        $completed = $push(PartnerAlert::KICK_COMPLETED, ['count' => 10, 'minutes' => 25]);
        $urgent = $push(PartnerAlert::KICK_RED_FLAG);

        expect($live['title'])->toContain('Aisyah')
            ->and($live['body'])->toContain('ke-4')
            ->and($completed['title'])->toContain('Aisyah')->toContain('disimpan')
            ->and($completed['body'])->toContain('10 sepakan')->toContain('25 minit')
            ->and($completed['data']['url'])->toBe('/alat/sepakan')
            // same slot: a new kick or the summary replaces the previous kick notification, and still alerts
            ->and($live['tag'])->toBe($completed['tag'])->not->toBe($urgent['tag'])
            ->and($live['renotify'])->toBeTrue()
            ->and($live['requireInteraction'] ?? false)->toBeFalse()
            ->and($urgent['requireInteraction'])->toBeTrue();
    });

    test('a 5-1-1 contraction pattern notifies the partner, an irregular one does not', function () {
        $this->actingAs($this->mother)->postJson('/alat/kontraksi', sharedContractionPayload(6, 600, 40));
        Notification::assertNothingSent();

        $this->actingAs($this->mother)->postJson('/alat/kontraksi', sharedContractionPayload(13, 300, 60))->assertJson(['pattern_511' => true]);

        Notification::assertSentToTimes($this->husband, PartnerAlert::class, 1);
    });

    test('re-syncing the same session does not alert twice', function () {
        $payload = sharedKickPayload(6, 120);

        $this->actingAs($this->mother)->postJson('/alat/sepakan', $payload);
        $this->actingAs($this->mother)->postJson('/alat/sepakan', $payload);

        Notification::assertSentToTimes($this->husband, PartnerAlert::class, 1);
    });

    test('the push message names the mother and links to the right page', function () {
        $message = (new PartnerAlert(PartnerAlert::CONTRACTION_511, 'Aisyah'))->toWebPush($this->husband, new PartnerAlert(PartnerAlert::CONTRACTION_511, 'Aisyah'))->toArray();

        expect($message['title'])->toContain('Aisyah')->toContain('5-1-1')
            ->and($message['data']['url'])->toBe('/alat/kontraksi');
    });

    test('appointment reminders also go to the partner', function () {
        $this->mother->updatePushSubscription('https://push.example.test/mother', 'k', 't', 'aesgcm');
        $this->husband->updatePushSubscription('https://push.example.test/husband', 'k', 't', 'aesgcm');
        Appointment::factory()->for($this->pregnancy)->create(['datetime' => now()->addMinutes(30), 'reminder_minutes_before' => 60]);

        $this->artisan('appointments:send-reminders')->assertSuccessful();

        Notification::assertSentTo($this->mother, AppointmentReminder::class);
        Notification::assertSentTo($this->husband, AppointmentReminder::class);
    });
});

describe('privacy', function () {
    test('the mother\'s export lists who she shared with', function () {
        $data = json_decode($this->actingAs($this->mother)->get('/profil/data/eksport.json')->streamedContent(), true);

        expect($data['pregnancies'][0]['partners'][0])->toMatchArray(['partner_name' => 'Hafiz Ahmad', 'status' => 'active', 'can_view_health' => false]);
    });

    test('the partner\'s export does not contain the mother\'s health data', function () {
        HealthLog::factory()->for($this->pregnancy)->create(['notes' => 'nota peribadi ibu']);
        $this->share->update(['can_view_health' => true]);

        $json = $this->actingAs($this->husband)->get('/profil/data/eksport.json')->streamedContent();
        $data = json_decode($json, true);

        expect($data['partner_access'][0]['owner_name'])->toBe('Aisyah Rahman')
            ->and($data['pregnancies'])->toBeEmpty()
            ->and($json)->not->toContain('nota peribadi ibu');
    });

    test('deleting the partner account removes the share but keeps the mother\'s records', function () {
        $log = HealthLog::factory()->for($this->pregnancy)->create(['created_by' => $this->husband->id]);

        $this->actingAs($this->husband)->delete('/profil/padam-akaun', ['password' => 'password', 'confirmation' => 'PADAM'])->assertRedirect('/');

        $this->assertModelMissing($this->share);
        expect($log->fresh())->not->toBeNull()->and($log->fresh()->created_by)->toBeNull();
    });

    test('deleting the mother\'s account removes the shares with it', function () {
        $this->actingAs($this->mother)->delete('/profil/padam-akaun', ['password' => 'password', 'confirmation' => 'PADAM'])->assertRedirect('/');

        $this->assertModelMissing($this->share);
        $this->assertModelExists($this->husband);
    });
});
