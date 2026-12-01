import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Check, Copy, Share2, Trash2, UserPlus } from 'lucide-react';
import { FormEventHandler, useState } from 'react';
import Field from '@/Components/Field';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card, CardTitle } from '@/Components/ui/card';
import { formatDate } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

interface Share {
    id: number;
    label: string;
    status: 'pending' | 'active';
    partner_name: string | null;
    can_view_health: boolean;
    notify_kick_sessions: boolean;
    expires_at: string | null;
    expired: boolean;
}

interface Props {
    shares: Share[];
    max: number;
    inviteLink: string | null;
}

/** A labelled on/off switch row (accessible: role="switch" + aria-checked). */
function SwitchRow({ id, title, hint, checked, onToggle }: { id: string; title: string; hint: string; checked: boolean; onToggle: () => void }) {
    return (
        <div className="flex items-start gap-3 rounded-2xl bg-muted p-3">
            <div className="min-w-0 flex-1">
                <p className="text-sm font-bold" id={id}>{title}</p>
                <p className="text-xs text-muted-foreground">{hint}</p>
            </div>
            <button type="button" role="switch" aria-checked={checked} aria-labelledby={id} onClick={onToggle}
                className={cn('relative h-8 w-14 shrink-0 rounded-full transition-colors', checked ? 'bg-primary' : 'bg-input')}>
                <span className={cn('absolute top-1 size-6 rounded-full bg-white shadow transition-all', checked ? 'left-7' : 'left-1')} />
            </button>
        </div>
    );
}

function InviteLink({ link }: { link: string }) {
    const t = useT();
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(link);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2500);
        } catch {
            /* clipboard unavailable – the link stays selectable below */
        }
    };

    const share = () => {
        void navigator.share?.({ text: t('partner.share_text'), url: link }).catch(() => undefined);
    };

    return (
        <Card className="border-2 border-primary/40 bg-blush">
            <CardTitle className="mb-1">{t('partner.link_title')}</CardTitle>
            <p className="mb-3 text-sm text-muted-foreground">{t('partner.link_help')}</p>
            <input readOnly value={link} onFocus={(e) => e.currentTarget.select()} aria-label={t('partner.link_title')}
                className="mb-3 block h-12 w-full rounded-2xl border-2 border-input bg-card px-4 text-sm" />
            <div className="flex gap-2">
                <Button className="flex-1" onClick={copy}>{copied ? <Check className="size-5" aria-hidden="true" /> : <Copy className="size-5" aria-hidden="true" />}{copied ? t('partner.copied') : t('partner.copy')}</Button>
                {typeof navigator !== 'undefined' && 'share' in navigator && (
                    <Button variant="outline" onClick={share}><Share2 className="size-5" aria-hidden="true" />{t('partner.share')}</Button>
                )}
            </div>
        </Card>
    );
}

export default function PartnerIndex({ shares, max, inviteLink }: Props) {
    const t = useT();
    const form = useForm({ label: t('partner.default_label') });
    const canInvite = shares.length < max;

    const invite: FormEventHandler = (e) => {
        e.preventDefault();
        form.post(route('partner.store'), { preserveScroll: true });
    };

    const toggle = (share: Share, field: 'can_view_health' | 'notify_kick_sessions') =>
        router.patch(route('partner.update', share.id), { [field]: !share[field] }, { preserveScroll: true });

    const revoke = (share: Share) => {
        if (window.confirm(t('partner.revoke_confirm'))) router.delete(route('partner.destroy', share.id), { preserveScroll: true });
    };

    return (
        <>
            <Head title={t('partner.title')} />
            <div className="mb-2 flex items-center gap-2">
                <Button asChild variant="ghost" size="icon" aria-label={t('common.back')}><Link href="/profil"><ArrowLeft className="size-6" aria-hidden="true" /></Link></Button>
                <h1 className="text-2xl font-extrabold">{t('partner.title')}</h1>
            </div>
            <p className="mb-4 text-muted-foreground">{t('partner.subtitle')}</p>

            <div className="space-y-4">
                {inviteLink && <InviteLink link={inviteLink} />}

                <Card>
                    <CardTitle className="mb-2">{t('partner.what_title')}</CardTitle>
                    <ul className="list-disc space-y-1 pl-5 text-sm">
                        {[1, 2, 3, 4].map((n) => <li key={n}>{t(`partner.can_${n}`)}</li>)}
                    </ul>
                    <p className="mt-3 text-xs text-muted-foreground">{t('partner.cannot')}</p>
                </Card>

                {canInvite && (
                    <Card>
                        <form onSubmit={invite} className="space-y-3">
                            <Field id="label" label={t('partner.label_field')} maxLength={40} value={form.data.label} onChange={(e) => form.setData('label', e.target.value)} error={form.errors.label} />
                            <Button type="submit" size="lg" className="w-full" disabled={form.processing}><UserPlus className="size-5" aria-hidden="true" />{t('partner.create_invite')}</Button>
                        </form>
                    </Card>
                )}

                <section aria-labelledby="share-list">
                    <h2 id="share-list" className="mb-2 text-lg font-bold">{t('partner.list_title')}</h2>
                    {shares.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('partner.empty')}</p>
                    ) : (
                        <ul className="space-y-3">
                            {shares.map((s) => (
                                <li key={s.id}>
                                    <Card className="space-y-3">
                                        <div className="flex items-center gap-3">
                                            <div className="min-w-0 flex-1">
                                                <p className="truncate font-bold">{s.partner_name ?? s.label}</p>
                                                <p className="text-sm text-muted-foreground">
                                                    {s.status === 'active' ? s.label : s.expired ? t('partner.status_expired') : t('partner.expires_on', { date: formatDate(s.expires_at ?? '') })}
                                                </p>
                                            </div>
                                            <Badge variant={s.status === 'active' ? 'success' : s.expired ? 'warning' : 'muted'}>
                                                {s.status === 'active' ? t('partner.status_active') : s.expired ? t('partner.status_expired') : t('partner.status_pending')}
                                            </Badge>
                                        </div>

                                        {s.status === 'active' && (
                                            <div className="space-y-2">
                                                <SwitchRow id={`health-${s.id}`} title={t('partner.health_toggle')} hint={t('partner.health_hint')}
                                                    checked={s.can_view_health} onToggle={() => toggle(s, 'can_view_health')} />
                                                <SwitchRow id={`kick-${s.id}`} title={t('partner.kick_toggle')} hint={t('partner.kick_hint')}
                                                    checked={s.notify_kick_sessions} onToggle={() => toggle(s, 'notify_kick_sessions')} />
                                            </div>
                                        )}

                                        <Button variant="ghost" size="sm" className="text-destructive" onClick={() => revoke(s)}>
                                            <Trash2 className="size-4" aria-hidden="true" />{s.status === 'active' ? t('partner.revoke') : t('partner.cancel_invite')}
                                        </Button>
                                    </Card>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}
