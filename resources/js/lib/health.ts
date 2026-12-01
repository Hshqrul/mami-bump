import type { SharedConfig } from '@/types';

export type AlertCode = 'bp_high' | 'sugar_fasting_high' | 'sugar_post_meal_high';

/** Mirror of App\Services\HealthAlertEvaluator – used for instant feedback while typing. */
export function evaluateAlerts(
    cfg: SharedConfig['health'],
    v: { systolic?: number | null; diastolic?: number | null; sugar?: number | null; context?: string | null },
): AlertCode[] {
    const out: AlertCode[] = [];
    if ((v.systolic != null && v.systolic >= cfg.bp_systolic) || (v.diastolic != null && v.diastolic >= cfg.bp_diastolic)) {
        out.push('bp_high');
    }
    if (v.sugar != null) {
        if (v.context === 'puasa' && v.sugar >= cfg.sugar_fasting) out.push('sugar_fasting_high');
        if (v.context === 'selepas_makan' && v.sugar >= cfg.sugar_post_meal) out.push('sugar_post_meal_high');
    }
    return out;
}

export const MOOD_EMOJI = ['😣', '😕', '😐', '🙂', '😄'] as const;
