import { Bell, BellOff } from 'lucide-react';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { useT } from '@/lib/i18n';
import { usePush } from '@/lib/push';

/** Enable/disable Web Push reminders on this device. */
export default function PushToggle() {
    const t = useT();
    const { state, busy, error, enable, disable } = usePush();

    if (state === 'loading') return null;

    const message =
        state === 'unsupported' ? t('appointments.push.unsupported')
        : state === 'unavailable' ? t('appointments.push.unavailable')
        : state === 'denied' ? t('appointments.push.denied')
        : state === 'on' ? t('appointments.push.enabled')
        : t('appointments.push.help');

    const disabledState = state === 'unsupported' || state === 'unavailable' || state === 'denied';

    return (
        <Card className="flex items-center gap-4 bg-lavender">
            <div className="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-card text-secondary-foreground">
                {state === 'on' ? <Bell className="size-6" aria-hidden="true" /> : <BellOff className="size-6" aria-hidden="true" />}
            </div>
            <div className="min-w-0 flex-1">
                <p className="font-bold">{t('appointments.push.title')}</p>
                <p className="text-sm text-muted-foreground" role="status">{error ? t('appointments.push.error') : message}</p>
            </div>
            {!disabledState && (
                <Button size="sm" variant={state === 'on' ? 'outline' : 'default'} disabled={busy} onClick={state === 'on' ? disable : enable}>
                    {state === 'on' ? t('appointments.push.disable') : t('appointments.push.enable')}
                </Button>
            )}
        </Card>
    );
}
