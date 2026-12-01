import { WifiOff } from 'lucide-react';
import { useT } from '@/lib/i18n';
import { useOnline } from '@/lib/online';

export default function OfflineBanner() {
    const t = useT();
    const online = useOnline();
    if (online) return null;

    return (
        <div role="status" className="flex items-center justify-center gap-2 bg-warning px-4 py-2 text-center text-sm font-semibold text-warning-foreground">
            <WifiOff className="size-4 shrink-0" aria-hidden="true" />
            {t('common.offline')}
        </div>
    );
}
