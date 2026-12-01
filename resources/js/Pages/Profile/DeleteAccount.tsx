import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, TriangleAlert } from 'lucide-react';
import { FormEventHandler } from 'react';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { useT } from '@/lib/i18n';

export default function DeleteAccount() {
    const t = useT();
    const word = t('data.delete_confirm_word');
    const { data, setData, delete: destroy, processing, errors } = useForm({ password: '', confirmation: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        destroy(route('privacy.destroy'));
    };

    return (
        <>
            <Head title={t('data.delete_page_title')} />
            <div className="mb-4 flex items-center gap-2">
                <Button asChild variant="ghost" size="icon" aria-label={t('common.back')}><Link href={route('privacy.data')}><ArrowLeft className="size-6" aria-hidden="true" /></Link></Button>
                <h1 className="text-2xl font-extrabold">{t('data.delete_page_title')}</h1>
            </div>

            <div role="alert" className="mb-4 flex gap-3 rounded-2xl bg-destructive p-4 text-destructive-foreground">
                <TriangleAlert className="mt-0.5 size-6 shrink-0" aria-hidden="true" />
                <div><p className="font-bold">{t('data.delete_warning')}</p><p className="mt-1 text-sm opacity-90">{t('data.delete_hint')}</p></div>
            </div>

            <Card>
                <form onSubmit={submit} className="space-y-4">
                    <Field id="password" type="password" label={t('data.delete_password')} value={data.password} autoComplete="current-password" required
                        onChange={(e) => setData('password', e.target.value)} error={errors.password} />
                    <Field id="confirmation" label={t('data.delete_confirm_label', { word })} value={data.confirmation} autoComplete="off" autoCapitalize="characters" required
                        onChange={(e) => setData('confirmation', e.target.value)} error={errors.confirmation} />
                    <Button type="submit" variant="destructive" size="lg" className="w-full" disabled={processing || data.confirmation !== word || !data.password}>{t('data.delete_button')}</Button>
                </form>
            </Card>
        </>
    );
}
