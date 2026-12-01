import { Head, Link } from '@inertiajs/react';
import { useT } from '@/lib/i18n';

export default function PrivacyNotice() {
    const t = useT();
    const sections = ['collect', 'use', 'rights', 'review'] as const;

    return (
        <>
            <Head title={t('privacy.notice_title')} />
            <h1 className="text-2xl font-extrabold">{t('privacy.notice_title')}</h1>
            <p className="mt-2 text-muted-foreground">{t('privacy.notice_intro')}</p>
            <div className="mt-6 space-y-5">
                {sections.map((s) => (
                    <section key={s}>
                        <h2 className="font-bold">{t(`privacy.sections.${s}_title`)}</h2>
                        <p className="mt-1 text-sm leading-relaxed text-muted-foreground">{t(`privacy.sections.${s}_body`)}</p>
                    </section>
                ))}
            </div>
            <Link href="/" onClick={(e) => { if (window.history.length > 1) { e.preventDefault(); window.history.back(); } }} className="mt-8 inline-flex min-h-11 items-center font-bold text-primary">
                ← {t('privacy.back')}
            </Link>
        </>
    );
}
