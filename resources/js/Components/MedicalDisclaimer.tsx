import { Info } from 'lucide-react';
import { useT } from '@/lib/i18n';

/** Footer note shown on info + log pages. */
export default function MedicalDisclaimer() {
    const t = useT();
    return (
        <p className="mt-8 flex items-start justify-center gap-2 px-2 text-center text-xs text-muted-foreground">
            <Info className="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
            {t('disclaimer')}
        </p>
    );
}
