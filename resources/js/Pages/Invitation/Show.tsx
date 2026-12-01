import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { useT } from '@/lib/i18n';

interface Props {
    state: 'ready' | 'invalid' | 'expired' | 'own' | 'busy';
    token: string | null;
    ownerName: string | null;
    label: string | null;
}

export default function InvitationShow({ state, token, ownerName, label }: Props) {
    const t = useT();
    const [busy, setBusy] = useState(false);

    const accept = () => {
        setBusy(true);
        router.post(route('partner.invitation.accept', token ?? ''), {}, { onFinish: () => setBusy(false) });
    };

    if (state !== 'ready') {
        return (
            <>
                <Head title={t('invitation.title')} />
                <Card className="mt-6 text-center">
                    <div className="mb-3 text-5xl" aria-hidden="true">{state === 'busy' ? '🙅' : '🔗'}</div>
                    <h1 className="text-xl font-extrabold">{t(`invitation.${state}_title`)}</h1>
                    <p className="mt-2 text-sm text-muted-foreground">{t(`invitation.${state}_body`)}</p>
                    <Button asChild className="mt-5 w-full"><Link href="/">{t('invitation.home')}</Link></Button>
                </Card>
            </>
        );
    }

    return (
        <>
            <Head title={t('invitation.title')} />
            <Card className="mt-6 text-center">
                <div className="mb-3 text-5xl" aria-hidden="true">💌</div>
                <h1 className="text-xl font-extrabold">{t('invitation.ready_title', { name: ownerName })}</h1>
                <p className="mt-2 text-sm text-muted-foreground">{t('invitation.ready_body', { label: (label ?? '').toLowerCase() })}</p>

                <div className="mt-4 rounded-2xl bg-muted p-4 text-left">
                    <p className="mb-2 text-sm font-bold">{t('invitation.you_can')}</p>
                    <ul className="list-disc space-y-1 pl-5 text-sm">
                        {[1, 2, 3, 4].map((n) => <li key={n}>{t(`partner.can_${n}`)}</li>)}
                    </ul>
                </div>

                <Button size="lg" className="mt-5 w-full" onClick={accept} disabled={busy}>{t('invitation.accept')}</Button>
            </Card>
        </>
    );
}
