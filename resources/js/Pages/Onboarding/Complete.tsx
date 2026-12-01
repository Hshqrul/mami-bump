import { Head, Link, usePage } from '@inertiajs/react';
import { motion } from 'framer-motion';
import WeekRing from '@/Components/WeekRing';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { formatDate } from '@/lib/format';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

/** Onboarding step 3 – summary of the calculation. */
export default function OnboardingComplete() {
    const t = useT();
    const { pregnancy } = usePage<PageProps>().props;
    if (!pregnancy) return null;

    return (
        <>
            <Head title={t('onboarding.step3_title')} />
            <div className="mb-6 flex gap-2" aria-hidden="true">
                {[1, 2, 3].map((n) => <span key={n} className="h-1.5 flex-1 rounded-full bg-primary" />)}
            </div>

            <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} className="flex flex-col items-center text-center">
                <h1 className="text-2xl font-extrabold">{t('onboarding.step3_title')} 🎉</h1>
                <p className="mt-1 mb-6 text-muted-foreground">{t('onboarding.step3_help')}</p>

                <WeekRing pregnancy={pregnancy} size={220} />

                <div className="mt-6 flex flex-wrap justify-center gap-2">
                    <Badge variant="lavender">{t(`trimester.${pregnancy.trimester}`)}</Badge>
                    <Badge variant="peach">{t('onboarding.summary_left', { days: pregnancy.days_left })}</Badge>
                </div>
                <p className="mt-3 font-semibold">{t('onboarding.summary_edd', { date: formatDate(pregnancy.edd_date) })}</p>
                {pregnancy.baby_nickname && <p className="mt-1 text-muted-foreground">👶 {pregnancy.baby_nickname}</p>}

                <Button asChild size="lg" className="mt-8 w-full">
                    <Link href="/utama">{t('onboarding.start')}</Link>
                </Button>
            </motion.div>
        </>
    );
}
