import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { useT } from '@/lib/i18n';

export default function ResetPassword({ token, email }: { token: string; email: string }) {
    const t = useT();
    const { data, setData, post, processing, errors, reset } = useForm({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('password.store'), { onFinish: () => reset('password', 'password_confirmation') });
    };

    return (
        <>
            <Head title={t('auth.reset_title')} />
            <h1 className="mb-6 text-2xl font-extrabold">{t('auth.reset_title')}</h1>
            <form onSubmit={submit} className="space-y-4">
                <Field id="email" type="email" label={t('auth.email')} value={data.email} autoComplete="username"
                    onChange={(e) => setData('email', e.target.value)} error={errors.email} />
                <Field id="password" type="password" label={t('auth.password')} value={data.password} autoComplete="new-password" autoFocus
                    onChange={(e) => setData('password', e.target.value)} error={errors.password} />
                <Field id="password_confirmation" type="password" label={t('auth.password_confirmation')} value={data.password_confirmation} autoComplete="new-password"
                    onChange={(e) => setData('password_confirmation', e.target.value)} error={errors.password_confirmation} />
                <Button type="submit" size="lg" className="w-full" disabled={processing}>{t('auth.reset_button')}</Button>
            </form>
        </>
    );
}
