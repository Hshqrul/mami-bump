<?php

use App\Models\HealthLog;
use App\Models\Pregnancy;
use App\Models\User;
use App\Services\HealthAlertEvaluator;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->pregnancy = Pregnancy::factory()->for($this->user)->atWeek(26)->create();
});

describe('gentle alert thresholds', function () {
    test('blood pressure: 140 systolic or 90 diastolic triggers, below does not', function (int $sys, int $dia, bool $alert) {
        expect(HealthAlertEvaluator::evaluate($sys, $dia, null, null) === ['bp_high'])->toBe($alert);
    })->with([
        'normal' => [120, 80, false],
        '139/89' => [139, 89, false],
        '140/89' => [140, 89, true],
        '139/90' => [139, 90, true],
        '150/95' => [150, 95, true],
    ]);

    test('fasting sugar: >= 5.1 triggers', function (float $v, bool $alert) {
        expect(HealthAlertEvaluator::evaluate(null, null, $v, 'puasa') === ['sugar_fasting_high'])->toBe($alert);
    })->with([[4.9, false], [5.0, false], [5.1, true], [6.4, true]]);

    test('post-meal sugar: >= 7.8 triggers', function (float $v, bool $alert) {
        expect(HealthAlertEvaluator::evaluate(null, null, $v, 'selepas_makan') === ['sugar_post_meal_high'])->toBe($alert);
    })->with([[7.7, false], [7.8, true], [9.0, true]]);

    test('the same reading is judged by its context (5.5 is high fasting but fine after a meal)', function () {
        expect(HealthAlertEvaluator::evaluate(null, null, 5.5, 'puasa'))->toBe(['sugar_fasting_high'])
            ->and(HealthAlertEvaluator::evaluate(null, null, 5.5, 'selepas_makan'))->toBe([]);
    });

    test('several warnings can fire together', function () {
        expect(HealthAlertEvaluator::evaluate(150, 95, 8.2, 'selepas_makan'))->toBe(['bp_high', 'sugar_post_meal_high']);
    });
});

test('a full log can be saved and is attached to the active pregnancy', function () {
    $this->actingAs($this->user)->post('/log', [
        'logged_at' => now()->subHour()->format('Y-m-d\TH:i'),
        'weight_kg' => '62.5', 'systolic' => 118, 'diastolic' => 76,
        'blood_sugar_mmol' => '4.8', 'sugar_context' => 'puasa',
        'symptoms' => ['mual', 'letih', 'mual'], 'mood' => 4, 'notes' => ' ok ',
    ])->assertRedirect('/log')->assertSessionHas('success')->assertSessionHas('health_alerts', []);

    $log = $this->pregnancy->healthLogs()->first();
    expect($log->weight_kg)->toBe(62.5)
        ->and($log->systolic)->toBe(118)
        ->and($log->blood_sugar_mmol)->toBe(4.8)
        ->and($log->symptoms)->toBe(['mual', 'letih'])
        ->and($log->mood)->toBe(4)
        ->and($log->notes)->toBe('ok');
});

test('a high reading saves the log and shows "consult your doctor" (no diagnosis)', function () {
    $this->actingAs($this->user)->post('/log', ['systolic' => 148, 'diastolic' => 94, 'blood_sugar_mmol' => 5.4, 'sugar_context' => 'puasa'])
        ->assertSessionHas('health_alerts', ['bp_high', 'sugar_fasting_high']);

    expect(HealthLog::count())->toBe(1);

    $this->actingAs($this->user)->get('/log')->assertInertia(fn ($page) => $page
        ->where('flash.alerts', ['bp_high', 'sugar_fasting_high']) // shown once on the redirect target
        ->where('recent.0.alerts', ['bp_high', 'sugar_fasting_high']));
});

test('log input is validated', function (array $payload, string $field) {
    $this->actingAs($this->user)->post('/log', $payload)->assertSessionHasErrors($field);
})->with([
    'empty log' => [[], 'weight_kg'],
    'weight out of range' => [['weight_kg' => 5], 'weight_kg'],
    'systolic without diastolic' => [['systolic' => 120], 'diastolic'],
    'systolic lower than diastolic' => [['systolic' => 80, 'diastolic' => 120], 'systolic'],
    'sugar without context' => [['blood_sugar_mmol' => 5.0], 'sugar_context'],
    'bad context' => [['blood_sugar_mmol' => 5.0, 'sugar_context' => 'sebelum_tidur'], 'sugar_context'],
    'mood out of range' => [['weight_kg' => 60, 'mood' => 9], 'mood'],
    'unknown symptom' => [['weight_kg' => 60, 'symptoms' => ['hantu']], 'symptoms.0'],
    'future date' => [['weight_kg' => 60, 'logged_at' => now()->addDay()->format('Y-m-d\TH:i')], 'logged_at'],
]);

test('a log can be edited and deleted', function () {
    $log = HealthLog::factory()->for($this->pregnancy)->create(['weight_kg' => 60]);

    $this->actingAs($this->user)->put("/log/{$log->id}", ['weight_kg' => 61.2])->assertRedirect('/log');
    expect($log->fresh()->weight_kg)->toBe(61.2);

    $this->actingAs($this->user)->delete("/log/{$log->id}")->assertRedirect('/log');
    $this->assertModelMissing($log);
});

test('index returns recent logs and deferred chart series', function () {
    HealthLog::factory()->for($this->pregnancy)->count(3)->create();

    $this->actingAs($this->user)->get('/log')->assertOk()->assertInertia(fn ($page) => $page
        ->component('HealthLogs/Index')
        ->has('recent', 3)
        ->missing('series')
        ->loadDeferredProps(fn ($p) => $p->has('series', 3)));
});
