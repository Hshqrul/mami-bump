<?php

use App\Services\PregnancyCalculator;
use Carbon\CarbonImmutable;

beforeEach(fn () => $this->calc = new PregnancyCalculator);

test('EDD is LMP plus 280 days (Naegele)', function () {
    expect(PregnancyCalculator::eddFromLmp('2026-01-01')->toDateString())->toBe('2026-10-08')
        ->and(PregnancyCalculator::eddFromLmp('2024-02-29')->toDateString())->toBe('2024-12-05');
});

test('LMP is derived from a doctor EDD by subtracting 280 days', function () {
    expect(PregnancyCalculator::lmpFromEdd('2026-10-08')->toDateString())->toBe('2026-01-01');
});

test('LMP to EDD and back is symmetric', function () {
    $lmp = '2026-03-17';
    $edd = PregnancyCalculator::eddFromLmp($lmp);
    expect(PregnancyCalculator::lmpFromEdd($edd)->toDateString())->toBe($lmp);
});

test('current week and day are computed from LMP', function () {
    $s = $this->calc->summarize('2026-01-01', '2026-06-21'); // 171 days = 24w3d

    expect($s['gestational_days'])->toBe(171)
        ->and($s['weeks'])->toBe(24)
        ->and($s['days'])->toBe(3)
        ->and($s['trimester'])->toBe(2)
        ->and($s['edd_date'])->toBe('2026-10-08')
        ->and($s['days_left'])->toBe(109)
        ->and($s['content_week'])->toBe(24);
});

test('progress is a percentage of 280 days', function () {
    $s = $this->calc->summarize('2026-01-01', CarbonImmutable::parse('2026-01-01')->addDays(140));

    expect($s['progress'])->toBe(50.0)->and($s['days_left'])->toBe(140);
});

test('trimester boundaries: 1st to 13w6d, 2nd 14w0d–27w6d, 3rd from 28w0d', function (int $weeks, int $days, int $trimester) {
    $s = $this->calc->summarize('2026-01-01', CarbonImmutable::parse('2026-01-01')->addDays($weeks * 7 + $days));

    expect($s['trimester'])->toBe($trimester);
})->with([
    'first day' => [0, 0, 1],
    '13w6d' => [13, 6, 1],
    '14w0d' => [14, 0, 2],
    '27w6d' => [27, 6, 2],
    '28w0d' => [28, 0, 3],
    '40w0d' => [40, 0, 3],
]);

test('after the EDD days_left is 0 and overdue days are counted; progress caps at 100', function () {
    $s = $this->calc->summarize('2026-01-01', '2026-10-11'); // EDD 2026-10-08 + 3

    expect($s['days_left'])->toBe(0)
        ->and($s['overdue_days'])->toBe(3)
        ->and($s['progress'])->toBe(100.0)
        ->and($s['is_term'])->toBeTrue();
});

test('content week is clamped to the 4–42 range of weekly content', function () {
    expect($this->calc->summarize('2026-01-01', '2026-01-10')['content_week'])->toBe(4)
        ->and($this->calc->summarize('2026-01-01', '2026-12-31')['content_week'])->toBe(42);
});

test('a future LMP never produces negative gestational age', function () {
    expect($this->calc->summarize('2026-06-01', '2026-05-01')['gestational_days'])->toBe(0);
});

test('"today" follows Asia/Kuala_Lumpur, not UTC', function () {
    // 23:30 UTC on 1 Mar is already 2 Mar 07:30 in Kuala Lumpur.
    $this->travelTo(Carbon\Carbon::parse('2026-03-01 23:30:00', 'UTC'));

    $s = $this->calc->summarize('2026-01-01');

    // Jan 1 -> Mar 2 = 60 days (it would be 59 if UTC were used).
    expect($s['gestational_days'])->toBe(60);
});
