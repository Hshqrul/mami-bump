import { usePage } from '@inertiajs/react';
import { MapPin, Phone } from 'lucide-react';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

export const MAPS_URL = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent('hospital berhampiran');

/** Inline call-999 + nearest-hospital buttons for red-flag alerts. */
export default function EmergencyActions() {
    const t = useT();
    const number = usePage<PageProps>().props.config.emergencyNumber;

    return (
        <div className="mt-4 grid gap-2 sm:grid-cols-2">
            <a href={`tel:${number}`} className="flex min-h-12 items-center justify-center gap-2 rounded-2xl bg-destructive-foreground px-4 font-bold text-destructive active:scale-[0.98]">
                <Phone className="size-5" aria-hidden="true" />{t('emergency.call')}
            </a>
            <a href={MAPS_URL} target="_blank" rel="noopener noreferrer" className="flex min-h-12 items-center justify-center gap-2 rounded-2xl border-2 border-destructive-foreground/60 px-4 font-bold">
                <MapPin className="size-5" aria-hidden="true" />{t('emergency.hospital')}
            </a>
        </div>
    );
}
