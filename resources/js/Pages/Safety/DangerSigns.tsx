import { Head } from '@inertiajs/react';
import EmergencyActions from '@/Components/EmergencyActions';
import MedicalDisclaimer from '@/Components/MedicalDisclaimer';
import { Card } from '@/Components/ui/card';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const SIGNS = [
    { key: 'bleeding', emoji: '🩸' },
    { key: 'water_breaking', emoji: '💧' },
    { key: 'severe_headache', emoji: '🤕' },
    { key: 'severe_swelling', emoji: '🦶' },
    { key: 'reduced_movement', emoji: '👶' },
    { key: 'high_fever', emoji: '🌡️' },
    { key: 'severe_pain', emoji: '⚡' },
] as const;

export default function DangerSigns() {
    const t = useT();

    return (
        <>
            <Head title={t('danger.title')} />
            <h1 className="text-2xl font-extrabold">🚨 {t('danger.title')}</h1>
            <p className="mt-1 mb-4 text-muted-foreground">{t('danger.subtitle')}</p>

            <div className="mb-5 rounded-2xl bg-destructive p-4 text-destructive-foreground">
                <p className="font-extrabold">{t('danger.emergency_label')}</p>
                <EmergencyActions />
            </div>

            <ul className="space-y-3">
                {SIGNS.map(({ key, emoji }) => {
                    const emergency = t(`danger.items.${key}.level`) === 'emergency';
                    return (
                        <li key={key}>
                            <Card className={cn('border-2', emergency ? 'border-destructive/50' : 'border-warning-foreground/30')}>
                                <div className="flex items-start gap-3">
                                    <span className={cn('flex size-12 shrink-0 items-center justify-center rounded-2xl text-2xl', emergency ? 'bg-destructive/15' : 'bg-warning')} aria-hidden="true">{emoji}</span>
                                    <div className="min-w-0">
                                        <h2 className="text-lg leading-tight font-extrabold">{t(`danger.items.${key}.title`)}</h2>
                                        <p className={cn('mt-0.5 inline-block rounded-full px-2 py-0.5 text-xs font-bold', emergency ? 'bg-destructive text-destructive-foreground' : 'bg-warning text-warning-foreground')}>
                                            {emergency ? t('danger.emergency_label') : t('danger.urgent_label')}
                                        </p>
                                        <p className="mt-2 text-sm leading-relaxed">{t(`danger.items.${key}.body`)}</p>
                                        <p className="mt-2 rounded-xl bg-muted p-3 text-sm leading-relaxed"><strong>{t('danger.action_title')}:</strong> {t(`danger.items.${key}.action`)}</p>
                                    </div>
                                </div>
                            </Card>
                        </li>
                    );
                })}
            </ul>

            <p className="mt-5 rounded-2xl bg-secondary p-4 text-sm text-secondary-foreground">{t('danger.note')}</p>
            <MedicalDisclaimer />
        </>
    );
}
