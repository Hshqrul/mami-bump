<?php

use App\Models\Appointment;
use App\Models\Pregnancy;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->pregnancy = Pregnancy::factory()->for($this->user)->atWeek(20)->create();
    $this->payload = [
        'title' => 'Pemeriksaan antenatal',
        'type' => 'klinik_kesihatan',
        'location' => 'Klinik Kesihatan Setapak',
        'datetime' => now()->addDays(3)->format('Y-m-d\T09:30'),
        'notes' => 'Bawa buku merah jambu',
        'reminder_minutes_before' => 60,
    ];
});

test('index separates upcoming and past appointments', function () {
    Appointment::factory()->for($this->pregnancy)->create(['title' => 'Akan datang']);
    Appointment::factory()->for($this->pregnancy)->past()->create(['title' => 'Sudah lepas']);
    Appointment::factory()->for($this->pregnancy)->completed()->create(['title' => 'Selesai awal']);

    $this->actingAs($this->user)->get('/temujanji')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Appointments/Index')
        ->has('upcoming', 1)
        ->where('upcoming.0.title', 'Akan datang')
        ->has('past', 2)
    );
});

test('an appointment can be created and is stored in Kuala Lumpur time', function () {
    $this->actingAs($this->user)->post('/temujanji', $this->payload)->assertRedirect()->assertSessionHasNoErrors();

    $a = $this->pregnancy->appointments()->first();
    expect($a->title)->toBe('Pemeriksaan antenatal')
        ->and($a->datetime->format('H:i'))->toBe('09:30')
        ->and($a->datetime->timezoneName)->toBe('Asia/Kuala_Lumpur')
        ->and($a->reminder_minutes_before)->toBe(60)
        ->and($a->completed_at)->toBeNull();
});

test('the dashboard shows the next upcoming appointment', function () {
    Appointment::factory()->for($this->pregnancy)->create(['title' => 'Kemudian', 'datetime' => now()->addDays(10)]);
    Appointment::factory()->for($this->pregnancy)->create(['title' => 'Dulu', 'datetime' => now()->addDays(2)]);

    $this->actingAs($this->user)->get('/utama')->assertInertia(fn ($page) => $page->where('nextAppointment.title', 'Dulu'));
});

test('appointment input is validated', function (array $override, string $field) {
    $this->actingAs($this->user)->post('/temujanji', array_merge($this->payload, $override))->assertSessionHasErrors($field);
})->with([
    'missing title' => [['title' => ''], 'title'],
    'unknown type' => [['type' => 'spa'], 'type'],
    'bad datetime' => [['datetime' => 'tomorrow-ish'], 'datetime'],
    'unsupported reminder' => [['reminder_minutes_before' => 7], 'reminder_minutes_before'],
    'notes too long' => [['notes' => str_repeat('x', 1001)], 'notes'],
]);

test('reminder is optional', function () {
    $this->actingAs($this->user)->post('/temujanji', array_merge($this->payload, ['reminder_minutes_before' => null]))
        ->assertSessionHasNoErrors();

    expect($this->pregnancy->appointments()->first()->reminder_minutes_before)->toBeNull();
});

test('an appointment can be edited and changing the time re-arms its reminder', function () {
    $a = Appointment::factory()->for($this->pregnancy)->create(['reminder_sent_at' => now()]);

    $this->actingAs($this->user)->put("/temujanji/{$a->id}", array_merge($this->payload, [
        'title' => 'Imbasan 20 minggu',
        'datetime' => now()->addDays(7)->format('Y-m-d\T14:00'),
    ]))->assertSessionHasNoErrors();

    $a->refresh();
    expect($a->title)->toBe('Imbasan 20 minggu')->and($a->reminder_sent_at)->toBeNull();
});

test('an appointment can be marked completed and un-completed', function () {
    $a = Appointment::factory()->for($this->pregnancy)->create();

    $this->actingAs($this->user)->patch("/temujanji/{$a->id}/selesai");
    expect($a->fresh()->completed_at)->not->toBeNull();

    $this->actingAs($this->user)->patch("/temujanji/{$a->id}/selesai");
    expect($a->fresh()->completed_at)->toBeNull();
});

test('an appointment can be deleted', function () {
    $a = Appointment::factory()->for($this->pregnancy)->create();

    $this->actingAs($this->user)->delete("/temujanji/{$a->id}")->assertRedirect();

    $this->assertModelMissing($a);
});
