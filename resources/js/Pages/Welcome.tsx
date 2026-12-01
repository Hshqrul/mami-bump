import { Head, Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { Button } from '@/Components/ui/button';
import { useT } from '@/lib/i18n';

export default function Welcome({ canLogin, canRegister }: { canLogin: boolean; canRegister: boolean }) {
    const t = useT();

    return (
        <>
            <Head title={t('welcome.title')} />
            <div className="flex flex-col items-center pt-6 text-center">
                <motion.div
                    initial={{ scale: 0.8, opacity: 0 }}
                    animate={{ scale: 1, opacity: 1 }}
                    transition={{ type: 'spring', stiffness: 160, damping: 14 }}
                    className="mb-6 flex size-36 items-center justify-center rounded-full bg-blush text-7xl shadow-soft"
                    aria-hidden="true"
                >
                    🤰
                </motion.div>
                <h1 className="text-3xl leading-tight font-extrabold">{t('welcome.title')}</h1>
                <p className="mt-3 max-w-sm text-muted-foreground">{t('welcome.subtitle')}</p>

                <div className="mt-8 w-full space-y-3">
                    {canRegister && (
                        <Button asChild size="lg" className="w-full">
                            <Link href={route('register')}>{t('welcome.register')}</Link>
                        </Button>
                    )}
                    {canLogin && (
                        <Button asChild size="lg" variant="outline" className="w-full">
                            <Link href={route('login')}>{t('welcome.login')}</Link>
                        </Button>
                    )}
                    <Link href="/privasi" className="block min-h-11 py-3 text-sm font-semibold text-primary">
                        {t('welcome.privacy')}
                    </Link>
                </div>
            </div>
        </>
    );
}
