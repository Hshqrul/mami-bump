import { Link, usePage } from '@inertiajs/react';
import { ChevronRight, MapPin, Phone, Siren } from 'lucide-react';
import { useState } from 'react';
import { Drawer, DrawerContent, DrawerDescription, DrawerTitle } from '@/Components/ui/drawer';
import { useT } from '@/lib/i18n';
import { haptic } from '@/lib/haptics';
import type { PageProps } from '@/types';

const MAPS_URL = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent('hospital berhampiran');

/** Persistent floating "Kecemasan" button + bottom sheet with tel:999 and nearest hospital. */
export default function EmergencyButton() {
    const t = useT();
    const [open, setOpen] = useState(false);
    const number = usePage<PageProps>().props.config.emergencyNumber;

    return (
        <>
            <button
                type="button"
                onClick={() => {
                    haptic.tap();
                    setOpen(true);
                }}
                aria-label={t('emergency.button')}
                className="fixed right-4 bottom-[calc(5.25rem+var(--safe-bottom))] z-40 flex h-12 items-center gap-2 rounded-full bg-destructive px-4 text-sm font-bold text-destructive-foreground shadow-lg transition-transform active:scale-95 motion-reduce:active:scale-100 md:right-6 md:bottom-6"
            >
                <Siren className="size-5" aria-hidden="true" />
                {t('emergency.button')}
            </button>

            <Drawer open={open} onOpenChange={setOpen}>
                <DrawerContent>
                    <DrawerTitle>🚨 {t('emergency.title')}</DrawerTitle>
                    <DrawerDescription>{t('emergency.description')}</DrawerDescription>

                    <div className="mt-5 space-y-3">
                        <a
                            href={`tel:${number}`}
                            className="flex min-h-16 items-center gap-4 rounded-2xl bg-destructive p-4 text-destructive-foreground active:scale-[0.98] motion-reduce:active:scale-100"
                        >
                            <Phone className="size-7 shrink-0" aria-hidden="true" />
                            <span className="flex-1">
                                <span className="block text-lg font-extrabold">{t('emergency.call')}</span>
                                <span className="block text-sm opacity-90">{t('emergency.call_hint')}</span>
                            </span>
                        </a>

                        <a
                            href={MAPS_URL}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="flex min-h-16 items-center gap-4 rounded-2xl bg-secondary p-4 text-secondary-foreground active:scale-[0.98] motion-reduce:active:scale-100"
                        >
                            <MapPin className="size-7 shrink-0" aria-hidden="true" />
                            <span className="flex-1">
                                <span className="block text-lg font-extrabold">{t('emergency.hospital')}</span>
                                <span className="block text-sm opacity-80">{t('emergency.hospital_hint')}</span>
                            </span>
                        </a>

                        <Link
                            href="/tanda-bahaya"
                            onClick={() => setOpen(false)}
                            className="flex min-h-14 items-center justify-between rounded-2xl border-2 border-input p-4 font-semibold"
                        >
                            {t('emergency.signs')}
                            <ChevronRight className="size-5" aria-hidden="true" />
                        </Link>
                    </div>
                </DrawerContent>
            </Drawer>
        </>
    );
}
