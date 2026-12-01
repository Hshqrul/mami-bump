import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { useT } from '@/lib/i18n';

export default function ForgotPassword({ status }: { status?: string }) {
    const t = useT();
    const { data, setData, post, processing, errors } = useForm({ email: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('password.email'));
    };

    return (
        <>
            <Head title={t('auth.forgot_title')} />
            <h1 className="text-2xl font-extrabold">{t('auth.forgot_title')}</h1>
            <p className="mt-1 mb-6 text-muted-foreground">{t('auth.forgot_help')}</p>
            {status && <div role="status" className="mb-4 rounded-2xl bg-success p-3 text-sm font-semibold text-success-foreground">{status}</div>}
            <form onSubmit={submit} className="space-y-4">
                <Field id="email" type="email" inputMode="email" label={t('auth.email')} value={data.email} autoFocus required
                    onChange={(e) => setData('email', e.target.value)} error={errors.email} />
                <Button type="submit" size="lg" className="w-full" disabled={processing}>{t('auth.forgot_send')}</Button>
            </form>
            <Link href={route('login')} className="mt-6 block min-h-11 py-3 text-center text-sm font-bold text-primary">{t('auth.login_title')}</Link>
        </>
    );
}
