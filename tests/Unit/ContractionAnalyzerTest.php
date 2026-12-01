<?php

use App\Services\ContractionAnalyzer;
use Carbon\CarbonImmutable;

/*
| 5-1-1: contractions every <= 5 min (start to start), lasting ~1 min (avg >= 45 s),
| sustained for >= 1 hour (first start -> last end), measured on the most recent unbroken run.
*/

beforeEach(function () {
    $this->analyzer = new ContractionAnalyzer;
    $this->t0 = CarbonImmutable::parse('2026-12-01 20:00:00');

    /** Build [start, end] pairs: $n contractions, every $interval s, each lasting $duration s. */
    $this->build = fn (int $n, int $interval, int $duration, int $offset = 0) => collect(range(0, $n - 1))
        ->map(fn ($i) => [
            $this->t0->addSeconds($offset + $i * $interval),
            $this->t0->addSeconds($offset + $i * $interval + $duration),
        ])->all();
});

test('no contractions means no pattern', function () {
    $r = $this->analyzer->analyze([]);

    expect($r['detected'])->toBeFalse()->and($r['count'])->toBe(0)->and($r['average_interval_seconds'])->toBeNull();
});

test('detects 5-1-1: every 5 minutes, 60 s long, for an hour', function () {
    // 13 contractions, 5 min apart: first start 0, last start 3600, last end 3660 => span 3660 s
    $r = $this->analyzer->analyze(($this->build)(13, 300, 60));

    expect($r['detected'])->toBeTrue()
        ->and($r['run_count'])->toBe(13)
        ->and($r['span_seconds'])->toBe(3660)
        ->and($r['average_interval_seconds'])->toBe(300)
        ->and($r['average_duration_seconds'])->toBe(60)
        ->and($r['progress'])->toBe(1.0);
});

test('closer-together contractions (every 3 min) for an hour also qualify', function () {
    expect($this->analyzer->analyze(($this->build)(21, 180, 70))['detected'])->toBeTrue();
});

test('not yet an hour: pattern is building but not detected', function () {
    // 10 contractions, 5 min apart => last end at 2760 s (46 min)
    $r = $this->analyzer->analyze(($this->build)(10, 300, 60));

    expect($r['detected'])->toBeFalse()
        ->and($r['span_seconds'])->toBe(2760)
        ->and($r['progress'])->toBeGreaterThan(0.7)->toBeLessThan(0.8);
});

test('intervals longer than 5 minutes do not qualify', function () {
    expect($this->analyzer->analyze(($this->build)(12, 360, 60))['detected'])->toBeFalse();
});

test('contractions shorter than ~1 minute (avg 30 s) do not qualify', function () {
    $r = $this->analyzer->analyze(($this->build)(14, 300, 30));

    expect($r['detected'])->toBeFalse()->and($r['progress'])->toBe(0.0);
});

test('boundaries: interval of exactly 300 s passes, 301 s breaks the run', function () {
    expect($this->analyzer->analyze(($this->build)(13, 300, 60))['detected'])->toBeTrue()
        ->and($this->analyzer->analyze(($this->build)(13, 301, 60))['detected'])->toBeFalse();
});

test('boundaries: exactly one hour span passes, one second less does not', function () {
    // 12 contractions at 300 s => last start 3300; duration 300 => last end 3600 exactly (but avg duration 300)
    $exact = collect(range(0, 11))->map(fn ($i) => [$this->t0->addSeconds($i * 300), $this->t0->addSeconds($i * 300 + 60)])->all();
    $exact[11][1] = $this->t0->addSeconds(3600);
    $short = $exact;
    $short[11][1] = $this->t0->addSeconds(3599);

    expect($this->analyzer->analyze($exact)['detected'])->toBeTrue()
        ->and($this->analyzer->analyze($short)['detected'])->toBeFalse();
});

test('45 seconds counts as about a minute; 44 does not', function () {
    expect($this->analyzer->analyze(($this->build)(13, 300, 45))['detected'])->toBeTrue()
        ->and($this->analyzer->analyze(($this->build)(13, 300, 44))['detected'])->toBeFalse();
});

test('only the most recent unbroken run counts: an old burst followed by a long gap resets', function () {
    $oldBurst = ($this->build)(13, 300, 60);                 // qualifying hour…
    $recent = ($this->build)(5, 300, 60, 3600 + 1800);       // …then a 30 min gap, then 5 new contractions

    $r = $this->analyzer->analyze([...$oldBurst, ...$recent]);

    expect($r['detected'])->toBeFalse()->and($r['run_count'])->toBe(5);
});

test('a pattern is still detected when contractions continue after a short irregular start', function () {
    $irregular = ($this->build)(3, 900, 40);                      // 15 min apart, early on
    $regular = ($this->build)(13, 300, 60, 2 * 900 + 600);         // then every 5 min for an hour

    $r = $this->analyzer->analyze([...$irregular, ...$regular]);

    expect($r['detected'])->toBeTrue()->and($r['run_count'])->toBe(13);
});

test('input order does not matter and an in-progress contraction is ignored', function () {
    $items = ($this->build)(13, 300, 60);
    $items[] = [$this->t0->addSeconds(3900), null]; // still ongoing
    shuffle($items);

    $r = $this->analyzer->analyze($items);

    expect($r['detected'])->toBeTrue()->and($r['count'])->toBe(13);
});

test('accepts ISO strings and reports last interval', function () {
    $r = $this->analyzer->analyze([
        ['2026-12-01T20:00:00+08:00', '2026-12-01T20:01:00+08:00'],
        ['2026-12-01T20:04:00+08:00', '2026-12-01T20:05:10+08:00'],
    ]);

    expect($r['last_interval_seconds'])->toBe(240)->and($r['average_duration_seconds'])->toBe(65);
});
