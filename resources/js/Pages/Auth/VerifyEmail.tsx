import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';
import { Button } from '@/Components/ui/button';
import { useT } from '@/lib/i18n';

export default function VerifyEmail({ status }: { status?: string }) {
    const t = useT();
    const { post, processing } = useForm({});

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('verification.send'));
    };

    return (
        <>
            <Head title={t('auth.verify_title')} />
            <h1 className="text-2xl font-extrabold">{t('auth.verify_title')}</h1>
            <p className="mt-1 mb-6 text-muted-foreground">{t('auth.verify_help')}</p>
            {status === 'verification-link-sent' && (
                <div role="status" className="mb-4 rounded-2xl bg-success p-3 text-sm font-semibold text-success-foreground">{t('auth.verify_sent')}</div>
            )}
            <form onSubmit={submit} className="space-y-3">
                <Button type="submit" size="lg" className="w-full" disabled={processing}>{t('auth.verify_resend')}</Button>
                <Link href={route('logout')} method="post" as="button" className="block min-h-11 w-full py-3 text-center text-sm font-bold text-primary">
                    {t('auth.logout')}
                </Link>
            </form>
        </>
    );
}
