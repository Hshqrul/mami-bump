<?php

namespace App\Services;

/**
 * Gentle "please consult your doctor" prompts. This is NOT a diagnosis.
 * Thresholds come from config/mami.php (TODO(medical-review)).
 *
 *  - bp_high:              systolic >= 140 OR diastolic >= 90
 *  - sugar_fasting_high:   fasting reading >= 5.1 mmol/L
 *  - sugar_post_meal_high: post-meal reading >= 7.8 mmol/L
 */
final class HealthAlertEvaluator
{
    public const BP_HIGH = 'bp_high';

    public const SUGAR_FASTING_HIGH = 'sugar_fasting_high';

    public const SUGAR_POST_MEAL_HIGH = 'sugar_post_meal_high';

    /** @return list<string> */
    public static function evaluate(?int $systolic, ?int $diastolic, ?float $sugar, ?string $sugarContext): array
    {
        $cfg = config('mami.health');
        $alerts = [];

        if (($systolic !== null && $systolic >= $cfg['bp_systolic'])
            || ($diastolic !== null && $diastolic >= $cfg['bp_diastolic'])) {
            $alerts[] = self::BP_HIGH;
        }

        if ($sugar !== null) {
            if ($sugarContext === 'puasa' && $sugar >= $cfg['sugar_fasting']) {
                $alerts[] = self::SUGAR_FASTING_HIGH;
            }
            if ($sugarContext === 'selepas_makan' && $sugar >= $cfg['sugar_post_meal']) {
                $alerts[] = self::SUGAR_POST_MEAL_HIGH;
            }
        }

        return $alerts;
    }
}
