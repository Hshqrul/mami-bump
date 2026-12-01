import ProgressRing from '@/Components/ProgressRing';
import { useT } from '@/lib/i18n';
import type { PregnancySummary } from '@/types';

/** Progress ring reading "Minggu 24 + 3 hari". */
export default function WeekRing({ pregnancy, size = 210 }: { pregnancy: PregnancySummary; size?: number }) {
    const t = useT();
    return (
        <ProgressRing
            value={pregnancy.progress}
            size={size}
            label={`${t('dashboard.week', { weeks: pregnancy.weeks, days: pregnancy.days })}, ${t('dashboard.weeks_progress', { percent: Math.round(pregnancy.progress) })}`}
        >
            <span className="text-sm font-bold tracking-wide text-muted-foreground uppercase">{t('dashboard.week_label')}</span>
            <span className="text-6xl leading-none font-extrabold text-primary">{pregnancy.weeks}</span>
            <span className="mt-1 text-base font-bold text-foreground">{t('dashboard.plus_days', { days: pregnancy.days })}</span>
        </ProgressRing>
    );
}
