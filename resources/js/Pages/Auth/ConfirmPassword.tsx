import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { useT } from '@/lib/i18n';

export default function ConfirmPassword() {
    const t = useT();
    const { data, setData, post, processing, errors, reset } = useForm({ password: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('password.confirm'), { onFinish: () => reset('password') });
    };

    return (
        <>
            <Head title={t('auth.confirm_title')} />
            <h1 className="text-2xl font-extrabold">{t('auth.confirm_title')}</h1>
            <p className="mt-1 mb-6 text-muted-foreground">{t('auth.confirm_help')}</p>
            <form onSubmit={submit} className="space-y-4">
                <Field id="password" type="password" label={t('auth.password')} value={data.password} autoFocus
                    onChange={(e) => setData('password', e.target.value)} error={errors.password} />
                <Button type="submit" size="lg" className="w-full" disabled={processing}>{t('common.continue')}</Button>
            </form>
        </>
    );
}
