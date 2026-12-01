import { Download, Smartphone } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { useT } from '@/lib/i18n';

interface BeforeInstallPromptEvent extends Event {
    prompt: () => Promise<void>;
    userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
}

/** "Install app" card: native prompt on Android/desktop Chrome, instructions on iOS Safari. */
export default function InstallPrompt() {
    const t = useT();
    const [deferred, setDeferred] = useState<BeforeInstallPromptEvent | null>(null);
    const [installed, setInstalled] = useState(false);
    const [isIos, setIsIos] = useState(false);

    useEffect(() => {
        const standalone = window.matchMedia('(display-mode: standalone)').matches || (navigator as Navigator & { standalone?: boolean }).standalone === true;
        setInstalled(standalone);
        setIsIos(/iphone|ipad|ipod/i.test(navigator.userAgent) && !standalone);

        const onPrompt = (e: Event) => {
            e.preventDefault();
            setDeferred(e as BeforeInstallPromptEvent);
        };
        const onInstalled = () => setInstalled(true);
        window.addEventListener('beforeinstallprompt', onPrompt);
        window.addEventListener('appinstalled', onInstalled);
        return () => {
            window.removeEventListener('beforeinstallprompt', onPrompt);
            window.removeEventListener('appinstalled', onInstalled);
        };
    }, []);

    if (installed) return null;
    if (!deferred && !isIos) return null;

    return (
        <Card className="flex items-center gap-4 bg-peach">
            <div className="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-card text-accent-foreground"><Smartphone className="size-6" aria-hidden="true" /></div>
            <div className="min-w-0 flex-1">
                <p className="font-bold">{t('install.title')}</p>
                <p className="text-sm text-muted-foreground">{deferred ? t('install.help') : t('install.ios')}</p>
            </div>
            {deferred && (
                <Button size="sm" onClick={async () => { await deferred.prompt(); setDeferred(null); }}>
                    <Download className="size-4" aria-hidden="true" />{t('install.button')}
                </Button>
            )}
        </Card>
    );
}
