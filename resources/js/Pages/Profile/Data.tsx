import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Download, FileSpreadsheet, Trash2 } from 'lucide-react';
import { Button } from '@/Components/ui/button';
import { Card, CardTitle } from '@/Components/ui/card';
import { formatDate } from '@/lib/format';
import { useT } from '@/lib/i18n';

export default function Data({ consent }: { consent: { at: string | null; version: string | null } }) {
    const t = useT();

    return (
        <>
            <Head title={t('data.title')} />
            <div className="mb-2 flex items-center gap-2">
                <Button asChild variant="ghost" size="icon" aria-label={t('common.back')}><Link href="/profil"><ArrowLeft className="size-6" aria-hidden="true" /></Link></Button>
                <h1 className="text-2xl font-extrabold">{t('data.title')}</h1>
            </div>
            <p className="mb-4 text-muted-foreground">{t('data.intro')}</p>

            <div className="space-y-4">
                <Card>
                    <CardTitle className="mb-1">{t('data.export_title')}</CardTitle>
                    <p className="mb-4 text-sm text-muted-foreground">{t('data.export_help')}</p>
                    <div className="grid gap-2 sm:grid-cols-2">
                        {/* Plain anchors: these are file downloads, not Inertia visits. */}
                        <Button asChild variant="secondary"><a href={route('privacy.export.json')} download><Download className="size-5" aria-hidden="true" />{t('data.export_json')}</a></Button>
                        <Button asChild variant="secondary"><a href={route('privacy.export.csv')} download><FileSpreadsheet className="size-5" aria-hidden="true" />{t('data.export_csv')}</a></Button>
                    </div>
                </Card>

                <Card>
                    <CardTitle className="mb-1">{t('data.consent_title')}</CardTitle>
                    {consent.at && <p className="text-sm text-muted-foreground">{t('data.consent_body', { date: formatDate(consent.at), version: consent.version ?? '—' })}</p>}
                    <Link href="/privasi" className="mt-2 inline-flex min-h-11 items-center font-bold text-primary">{t('data.notice')}</Link>
                </Card>

                <Card className="border-destructive/40">
                    <CardTitle className="mb-3">{t('data.delete_title')}</CardTitle>
                    <Button asChild variant="outline" className="w-full text-destructive"><Link href={route('privacy.delete')}><Trash2 className="size-5" aria-hidden="true" />{t('data.delete_link')}</Link></Button>
                </Card>
            </div>
        </>
    );
}
