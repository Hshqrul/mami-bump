import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { useT } from '@/lib/i18n';

export default function Login({ status, canResetPassword }: { status?: string; canResetPassword: boolean }) {
    const t = useT();
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('login'), { onFinish: () => reset('password') });
    };

    return (
        <>
            <Head title={t('auth.login_title')} />
            <h1 className="text-2xl font-extrabold">{t('auth.login_title')}</h1>
            <p className="mt-1 mb-6 text-muted-foreground">{t('auth.login_subtitle')}</p>

            {status && <div role="status" className="mb-4 rounded-2xl bg-success p-3 text-sm font-semibold text-success-foreground">{status}</div>}

            <form onSubmit={submit} className="space-y-4">
                <Field id="email" type="email" inputMode="email" label={t('auth.email')} value={data.email} autoComplete="username" autoFocus required
                    onChange={(e) => setData('email', e.target.value)} error={errors.email} />
                <Field id="password" type="password" label={t('auth.password')} value={data.password} autoComplete="current-password" required
                    onChange={(e) => setData('password', e.target.value)} error={errors.password} />

                <label className="flex min-h-11 items-center gap-3 text-sm font-medium">
                    <Checkbox checked={data.remember} onCheckedChange={(v) => setData('remember', v === true)} />
                    {t('auth.remember')}
                </label>

                <Button type="submit" size="lg" className="w-full" disabled={processing}>{t('auth.login_button')}</Button>
            </form>

            <div className="mt-6 space-y-2 text-center text-sm">
                {canResetPassword && (
                    <Link href={route('password.request')} className="block min-h-11 py-3 font-semibold text-primary">{t('auth.forgot')}</Link>
                )}
                <p className="text-muted-foreground">
                    {t('auth.no_account')}{' '}
                    <Link href={route('register')} className="font-bold text-primary">{t('auth.register_title')}</Link>
                </p>
            </div>
        </>
    );
}
