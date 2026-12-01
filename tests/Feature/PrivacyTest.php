<?php

use App\Models\Appointment;
use App\Models\Contraction;
use App\Models\ContractionSession;
use App\Models\HealthLog;
use App\Models\KickSession;
use App\Models\Pregnancy;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create(['name' => 'Aisyah', 'email' => 'aisyah@example.test', 'consented_at' => now(), 'consent_version' => '2026-12']);
    $this->pregnancy = Pregnancy::factory()->for($this->user)->atWeek(30)->create(['baby_nickname' => 'Si Kecil']);
    Appointment::factory()->for($this->pregnancy)->create(['title' => 'Antenatal Aisyah']);
    HealthLog::factory()->for($this->pregnancy)->create(['weight_kg' => 64.2, 'notes' => '=HYPERLINK("http://evil")']);
    KickSession::factory()->for($this->pregnancy)->create();
    $session = ContractionSession::factory()->for($this->pregnancy)->create();
    Contraction::create(['contraction_session_id' => $session->id, 'started_at' => now()->subHour(), 'ended_at' => now()->subHour()->addMinute()]);

    // Another user's data that must never leak.
    $this->other = User::factory()->create(['email' => 'rahsia@example.test']);
    $otherPregnancy = Pregnancy::factory()->for($this->other)->atWeek(12)->create(['baby_nickname' => 'RAHSIA']);
    Appointment::factory()->for($otherPregnancy)->create(['title' => 'Temujanji Rahsia']);
    HealthLog::factory()->for($otherPregnancy)->create(['notes' => 'nota rahsia']);
});

test('the data page shows consent details', function () {
    $this->actingAs($this->user)->get('/profil/data')->assertOk()->assertInertia(fn ($p) => $p
        ->component('Profile/Data')->where('consent.version', '2026-12'));
});

test('JSON export contains all my data and nothing from other users', function () {
    $res = $this->actingAs($this->user)->get('/profil/data/eksport.json')->assertOk()
        ->assertHeader('content-disposition');
    $json = $res->streamedContent();
    $data = json_decode($json, true);

    expect($data['user']['email'])->toBe('aisyah@example.test')
        ->and($data['user']['consent_version'])->toBe('2026-12')
        ->and($data['pregnancies'])->toHaveCount(1)
        ->and($data['pregnancies'][0]['baby_nickname'])->toBe('Si Kecil')
        ->and($data['pregnancies'][0]['appointments'][0]['title'])->toBe('Antenatal Aisyah')
        ->and($data['pregnancies'][0]['health_logs'][0]['weight_kg'])->toBe(64.2)
        ->and($data['pregnancies'][0]['kick_sessions'])->toHaveCount(1)
        ->and($data['pregnancies'][0]['contraction_sessions'][0]['contractions'])->toHaveCount(1);

    expect($json)->not->toContain('RAHSIA')->not->toContain('rahsia')->not->toContain('Rahsia');
});

test('CSV export is a zip of per-dataset CSV files without other users\' data', function () {
    $response = $this->actingAs($this->user)->get('/profil/data/eksport.csv')->assertOk();
    $response->assertHeader('content-type', 'application/zip');

    $path = $response->baseResponse->getFile()->getPathname();
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();

    $names = collect(range(0, $zip->numFiles - 1))->map(fn ($i) => $zip->getNameIndex($i))->sort()->values()->all();
    expect($names)->toBe(['kehamilan.csv', 'kontraksi.csv', 'log_kesihatan.csv', 'profil.csv', 'sepakan.csv', 'temujanji.csv']);

    $all = collect($names)->map(fn ($n) => $zip->getFromName($n))->implode("\n");
    expect($all)->toContain('Antenatal Aisyah')->toContain('64.2')
        ->and($all)->not->toContain('Rahsia')->not->toContain('RAHSIA')->not->toContain('rahsia')
        // formula injection guard on free text
        ->and($zip->getFromName('log_kesihatan.csv'))->toContain("'=HYPERLINK");
    $zip->close();
});

test('exports require login', function () {
    $this->get('/profil/data/eksport.json')->assertRedirect('/login');
    $this->get('/profil/data/eksport.csv')->assertRedirect('/login');
});

describe('account deletion', function () {
    test('needs the right password and the confirmation word', function () {
        $this->actingAs($this->user)->delete('/profil/padam-akaun', ['password' => 'wrong', 'confirmation' => 'PADAM'])->assertSessionHasErrors('password');
        $this->actingAs($this->user)->delete('/profil/padam-akaun', ['password' => 'password', 'confirmation' => 'tidak'])->assertSessionHasErrors('confirmation');

        $this->assertModelExists($this->user);
    });

    test('deletes the account and cascades to every record, leaving others untouched', function () {
        $this->user->updatePushSubscription('https://push.example.test/x', 'k', 't', 'aesgcm');

        $this->actingAs($this->user)->delete('/profil/padam-akaun', ['password' => 'password', 'confirmation' => 'PADAM'])->assertRedirect('/');

        $this->assertGuest();
        $this->assertModelMissing($this->user);
        expect(Pregnancy::where('user_id', $this->user->id)->count())->toBe(0)
            ->and(Appointment::where('title', 'Antenatal Aisyah')->count())->toBe(0)
            ->and(HealthLog::count())->toBe(1)           // only the other user's log remains
            ->and(KickSession::count())->toBe(0)
            ->and(ContractionSession::count())->toBe(0)
            ->and(Contraction::count())->toBe(0)
            ->and(DB::table('push_subscriptions')->count())->toBe(0);

        $this->assertModelExists($this->other);
        expect(Appointment::count())->toBe(1);
    });
});
