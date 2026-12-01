<?php

/*
|--------------------------------------------------------------------------
| Mami Bump – domain configuration
|--------------------------------------------------------------------------
| Thresholds here are *general screening prompts* only (not a diagnosis).
| TODO(medical-review): have a qualified medical professional confirm every
| value below before public launch.
*/

return [
    'consent_version' => '2026-12',

    // Pregnancy length used by Naegele's rule: LMP + 280 days.
    'pregnancy_days' => 280,

    'emergency_number' => '999',

    'health' => [
        // Gentle "please consult your doctor" thresholds.
        'bp_systolic' => 140,
        'bp_diastolic' => 90,
        'sugar_fasting' => 5.1,   // mmol/L
        'sugar_post_meal' => 7.8, // mmol/L
    ],

    'kicks' => [
        'target' => 10,
        'window_minutes' => 120, // fewer than target within this window => red flag
    ],

    'contractions' => [
        // 5-1-1 rule: every <=5 min, lasting ~1 min, for >=1 hour.
        'max_interval_seconds' => 300,
        'min_duration_seconds' => 45, // "~1 minute" – lenient so we err on the side of caution
        'min_span_seconds' => 3600,
        'min_contractions' => 6,
    ],
];
