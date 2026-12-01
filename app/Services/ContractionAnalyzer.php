<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * 5-1-1 rule detection: contractions every <= 5 minutes, each lasting about
 * 1 minute, for at least 1 hour  =>  "go to the hospital".
 *
 * Definition used (thresholds in config/mami.php, TODO(medical-review)):
 *  - Only completed contractions (with an end time) count.
 *  - The *trailing run* is the most recent unbroken chain where each
 *    start-to-start interval is <= max_interval_seconds (300 s). A longer gap
 *    resets the chain, so an old burst of contractions never keeps the alert on.
 *  - The pattern is detected when the run
 *      spans >= min_span_seconds (3600 s, first start -> last end),
 *      has >= min_contractions contractions, and
 *      has an average duration >= min_duration_seconds (45 s, "about a minute").
 *
 * The same logic is mirrored in resources/js/lib/contractions.ts so the timer
 * works offline – keep both in sync.
 */
class ContractionAnalyzer
{
    /**
     * @param  iterable<array{0: CarbonInterface|string, 1: CarbonInterface|string|null}>  $contractions  [start, end] pairs
     * @return array{
     *   detected: bool, count: int, run_count: int, span_seconds: int, progress: float,
     *   average_duration_seconds: ?int, average_interval_seconds: ?int, last_interval_seconds: ?int,
     * }
     */
    public function analyze(iterable $contractions): array
    {
        $cfg = config('mami.contractions');

        $items = [];
        foreach ($contractions as [$start, $end]) {
            if ($end === null) {
                continue; // still in progress
            }
            $s = CarbonImmutable::parse($start)->getTimestamp();
            $e = CarbonImmutable::parse($end)->getTimestamp();
            if ($e >= $s) {
                $items[] = ['s' => $s, 'e' => $e];
            }
        }
        usort($items, fn ($a, $b) => $a['s'] <=> $b['s']);

        $count = count($items);
        $empty = [
            'detected' => false, 'count' => $count, 'run_count' => 0, 'span_seconds' => 0, 'progress' => 0.0,
            'average_duration_seconds' => null, 'average_interval_seconds' => null, 'last_interval_seconds' => null,
        ];
        if ($count === 0) {
            return $empty;
        }

        // Walk back from the latest contraction while the chain holds.
        $first = $count - 1;
        while ($first > 0 && ($items[$first]['s'] - $items[$first - 1]['s']) <= $cfg['max_interval_seconds']) {
            $first--;
        }
        $run = array_slice($items, $first);
        $runCount = count($run);

        $durations = array_map(fn ($i) => $i['e'] - $i['s'], $run);
        $intervals = [];
        for ($i = 1; $i < $runCount; $i++) {
            $intervals[] = $run[$i]['s'] - $run[$i - 1]['s'];
        }

        $span = $run[$runCount - 1]['e'] - $run[0]['s'];
        $avgDuration = (int) round(array_sum($durations) / $runCount);
        $avgInterval = $intervals ? (int) round(array_sum($intervals) / count($intervals)) : null;
        $lastInterval = $count > 1 ? $items[$count - 1]['s'] - $items[$count - 2]['s'] : null;

        $durationOk = $avgDuration >= $cfg['min_duration_seconds'];
        $detected = $span >= $cfg['min_span_seconds'] && $runCount >= $cfg['min_contractions'] && $durationOk;

        return [
            'detected' => $detected,
            'count' => $count,
            'run_count' => $runCount,
            'span_seconds' => $span,
            // How far along the 1-hour window the qualifying run is (0–1); only meaningful if durations are long enough.
            'progress' => $durationOk && $runCount > 1 ? round(min(1, $span / $cfg['min_span_seconds']), 3) : 0.0,
            'average_duration_seconds' => $avgDuration,
            'average_interval_seconds' => $avgInterval,
            'last_interval_seconds' => $lastInterval,
        ];
    }
}
