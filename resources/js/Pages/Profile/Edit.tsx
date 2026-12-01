import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ChevronRight, LogOut, Monitor, Moon, Sun } from 'lucide-react';
import { FormEventHandler } from 'react';
import Field from '@/Components/Field';
import InstallPrompt from '@/Components/InstallPrompt';
import MedicalDisclaimer from '@/Components/MedicalDisclaimer';
import PushToggle from '@/Components/PushToggle';
import { Button } from '@/Components/ui/button';
import { Card, CardTitle } from '@/Components/ui/card';
import { useT } from '@/lib/i18n';
import { useTheme, type ThemeMode } from '@/lib/theme';
import { cn } from '@/lib/utils';
import type { PageProps } from '@/types';

interface Props {
    profile: { name: string; email: string; locale: string };
    pregnancyDates: { lmp_date: string; edd_date: string; edd_source: 'lmp' | 'doctor' } | null;
}

export default function ProfileEdit({ profile, pregnancyDates }: Props) {
    const t = useT();
    const { pregnancy, sharing } = usePage<PageProps>().props;
    const { mode, setMode } = useTheme();
    const isPartner = sharing?.role === 'partner';

    const leave = () => {
        if (sharing?.shareId && window.confirm(t('partner.leave_confirm'))) {
            router.delete(route('partner.destroy', sharing.shareId));
        }
    };

    const account = useForm({ name: profile.name, email: profile.email });
    const password = useForm({ current_password: '', password: '', password_confirmation: '' });
    const dates = useForm({
        source: (pregnancyDates?.edd_source ?? 'lmp') as 'lmp' | 'doctor',
        date: pregnancyDates ? (pregnancyDates.edd_source === 'doctor' ? pregnancyDates.edd_date : pregnancyDates.lmp_date) : '',
        baby_nickname: pregnancy?.baby_nickname ?? '',
    });

    const saveAccount: FormEventHandler = (e) => {
        e.preventDefault();
        account.patch(route('profile.update'), { preserveScroll: true });
    };
    const savePassword: FormEventHandler = (e) => {
        e.preventDefault();
        password.put(route('password.update'), { preserveScroll: true, onSuccess: () => password.reset() });
    };
    const saveDates: FormEventHandler = (e) => {
        e.preventDefault();
        if (pregnancy) dates.put(route('pregnancy.update', pregnancy.id), { preserveScroll: true });
    };
    const markDelivered = () => {
        if (pregnancy && window.confirm(t('profile.delivered_confirm'))) {
            router.post(route('pregnancy.deliver', pregnancy.id));
        }
    };

    const themes: { value: ThemeMode; icon: typeof Sun; label: string }[] = [
        { value: 'system', icon: Monitor, label: t('profile.theme_system') },
        { value: 'light', icon: Sun, label: t('profile.theme_light') },
        { value: 'dark', icon: Moon, label: t('profile.theme_dark') },
    ];

    return (
        <>
            <Head title={t('profile.title')} />
            <h1 className="mb-4 text-2xl font-extrabold">{t('profile.title')}</h1>

            <div className="space-y-5">
                <Card>
                    <CardTitle className="mb-4">{t('profile.account')}</CardTitle>
                    <form onSubmit={saveAccount} className="space-y-4">
                        <Field id="name" label={t('auth.name')} value={account.data.name} onChange={(e) => account.setData('name', e.target.value)} error={account.errors.name} autoComplete="name" required />
                        <Field id="email" type="email" label={t('auth.email')} value={account.data.email} onChange={(e) => account.setData('email', e.target.value)} error={account.errors.email} autoComplete="username" required />
                        <Button type="submit" disabled={account.processing}>{t('profile.save_changes')}</Button>
                    </form>
                </Card>

                {isPartner && (
                    <Card className="bg-secondary">
                        <CardTitle className="mb-1">💜 {t('partner.shared_with_you', { name: sharing?.ownerName })}</CardTitle>
                        <p className="mb-3 text-sm text-secondary-foreground">{t('partner.partner_view_hint')}</p>
                        <Button variant="outline" size="sm" onClick={leave}>{t('partner.leave')}</Button>
                    </Card>
                )}

                {pregnancy && !isPartner && (
                    <Card>
                        <CardTitle className="mb-4">{t('profile.pregnancy')}</CardTitle>
                        <form onSubmit={saveDates} className="space-y-4">
                            <div className="grid grid-cols-2 gap-2" role="radiogroup" aria-label={t('onboarding.step1_title')}>
                                {(['lmp', 'doctor'] as const).map((s) => (
                                    <button key={s} type="button" role="radio" aria-checked={dates.data.source === s}
                                        onClick={() => dates.setData({ ...dates.data, source: s, date: '' })}
                                        className={cn('min-h-12 rounded-2xl border-2 px-3 text-sm font-bold', dates.data.source === s ? 'border-primary bg-blush text-primary' : 'border-input')}>
                                        {s === 'lmp' ? 'LMP' : 'EDD'}
                                    </button>
                                ))}
                            </div>
                            <Field id="date" type="date" label={dates.data.source === 'lmp' ? t('onboarding.lmp_label') : t('onboarding.edd_label')}
                                value={dates.data.date} onChange={(e) => dates.setData('date', e.target.value)} error={dates.errors.date} required />
                            <Field id="baby_nickname" label={`${t('onboarding.nickname_label')} (${t('common.optional')})`} maxLength={40}
                                value={dates.data.baby_nickname} onChange={(e) => dates.setData('baby_nickname', e.target.value)} error={dates.errors.baby_nickname} />
                            <div className="flex flex-wrap gap-3">
                                <Button type="submit" disabled={dates.processing}>{t('profile.save_changes')}</Button>
                                <Button type="button" variant="soft" onClick={markDelivered}>{t('profile.delivered')}</Button>
                            </div>
                        </form>
                    </Card>
                )}

                <Card>
                    <CardTitle className="mb-4">{t('profile.appearance')}</CardTitle>
                    <div className="grid grid-cols-3 gap-2" role="radiogroup" aria-label={t('profile.theme')}>
                        {themes.map(({ value, icon: Icon, label }) => (
                            <button key={value} type="button" role="radio" aria-checked={mode === value} onClick={() => setMode(value)}
                                className={cn('flex min-h-16 flex-col items-center justify-center gap-1 rounded-2xl border-2 text-xs font-bold', mode === value ? 'border-primary bg-blush text-primary' : 'border-input')}>
                                <Icon className="size-5" aria-hidden="true" />{label}
                            </button>
                        ))}
                    </div>
                </Card>

                <Card>
                    <CardTitle className="mb-4">{t('profile.password_title')}</CardTitle>
                    <form onSubmit={savePassword} className="space-y-4">
                        <Field id="current_password" type="password" label={t('profile.current_password')} value={password.data.current_password} autoComplete="current-password"
                            onChange={(e) => password.setData('current_password', e.target.value)} error={password.errors.current_password} />
                        <Field id="password" type="password" label={t('profile.new_password')} value={password.data.password} autoComplete="new-password"
                            onChange={(e) => password.setData('password', e.target.value)} error={password.errors.password} />
                        <Field id="password_confirmation" type="password" label={t('auth.password_confirmation')} value={password.data.password_confirmation} autoComplete="new-password"
                            onChange={(e) => password.setData('password_confirmation', e.target.value)} error={password.errors.password_confirmation} />
                        <Button type="submit" variant="secondary" disabled={password.processing}>{t('profile.save_changes')}</Button>
                    </form>
                </Card>

                <InstallPrompt />
                <PushToggle />

                <Card className="divide-y divide-border p-0">
                    {!isPartner && <Link href={route('partner.index')} className="flex min-h-14 items-center justify-between px-5 font-semibold text-primary">💑 {t('partner.title')}<ChevronRight className="size-5" aria-hidden="true" /></Link>}
                    <Link href={route('privacy.data')} className="flex min-h-14 items-center justify-between px-5 font-semibold text-primary">{t('profile.privacy')}<ChevronRight className="size-5" aria-hidden="true" /></Link>
                    <Link href="/privasi" className="flex min-h-14 items-center justify-between px-5 font-semibold text-primary">{t('data.notice')}<ChevronRight className="size-5" aria-hidden="true" /></Link>
                    <Link href="/tanda-bahaya" className="flex min-h-14 items-center justify-between px-5 font-semibold text-primary">{t('danger.title')}<ChevronRight className="size-5" aria-hidden="true" /></Link>
                </Card>

                <Button variant="outline" className="w-full" onClick={() => router.post(route('logout'))}>
                    <LogOut className="size-5" aria-hidden="true" />{t('auth.logout')}
                </Button>
            </div>
            <MedicalDisclaimer />
        </>
    );
}
