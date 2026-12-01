import { TriangleAlert } from 'lucide-react';
import { useT } from '@/lib/i18n';

/** Gentle (non-diagnostic) warning: "Sila rujuk doktor/klinik anda". */
export default function HealthAlert({ codes }: { codes: string[] }) {
    const t = useT();
    if (codes.length === 0) return null;

    return (
        <div role="alert" className="rounded-2xl border-2 border-warning-foreground/40 bg-warning p-4 text-warning-foreground">
            <p className="flex items-center gap-2 text-base font-extrabold">
                <TriangleAlert className="size-5 shrink-0" aria-hidden="true" />
                {t('health.see_doctor')}
            </p>
            <ul className="mt-2 list-disc space-y-1 pl-6 text-sm">
                {codes.map((c) => <li key={c}>{t(`health.alerts.${c === 'bp_high' ? 'bp_high_generic' : c}`)}</li>)}
            </ul>
            <p className="mt-2 text-xs opacity-90">{t('health.alert_note')}</p>
        </div>
    );
}
