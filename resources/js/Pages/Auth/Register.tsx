import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { FieldError } from '@/Components/ui/label';
import { useT } from '@/lib/i18n';

export default function Register() {
    const t = useT();
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        consent: false,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('register'), { onFinish: () => reset('password', 'password_confirmation') });
    };

    return (
        <>
            <Head title={t('auth.register_title')} />
            <h1 className="text-2xl font-extrabold">{t('auth.register_title')}</h1>
            <p className="mt-1 mb-6 text-muted-foreground">{t('auth.register_subtitle')}</p>

            <form onSubmit={submit} className="space-y-4">
                <Field id="name" label={t('auth.name')} value={data.name} autoComplete="name" autoFocus required
                    onChange={(e) => setData('name', e.target.value)} error={errors.name} />
                <Field id="email" type="email" inputMode="email" label={t('auth.email')} value={data.email} autoComplete="username" required
                    onChange={(e) => setData('email', e.target.value)} error={errors.email} />
                <Field id="password" type="password" label={t('auth.password')} value={data.password} autoComplete="new-password" required
                    onChange={(e) => setData('password', e.target.value)} error={errors.password} />
                <Field id="password_confirmation" type="password" label={t('auth.password_confirmation')} value={data.password_confirmation} autoComplete="new-password" required
                    onChange={(e) => setData('password_confirmation', e.target.value)} error={errors.password_confirmation} />

                {/* PDPA 2010 consent */}
                <div className="rounded-2xl bg-card p-4 shadow-soft">
                    <label className="flex cursor-pointer items-start gap-3 text-sm leading-relaxed">
                        <Checkbox id="consent" checked={data.consent} onCheckedChange={(v) => setData('consent', v === true)} aria-describedby={errors.consent ? 'consent-error' : undefined} />
                        <span>{t('auth.consent')}</span>
                    </label>
                    <Link href="/privasi" className="mt-2 ml-10 inline-block min-h-11 py-2 text-sm font-bold text-primary">
                        {t('auth.consent_link')}
                    </Link>
                    <FieldError id="consent-error" message={errors.consent} />
                </div>

                <Button type="submit" size="lg" className="w-full" disabled={processing}>{t('auth.register_button')}</Button>
            </form>

            <p className="mt-6 text-center text-sm text-muted-foreground">
                {t('auth.have_account')}{' '}
                <Link href={route('login')} className="font-bold text-primary">{t('auth.login_title')}</Link>
            </p>
        </>
    );
}
