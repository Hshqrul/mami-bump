import { Head, Link, usePage } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { Baby, CalendarPlus, ChevronRight, ClipboardPlus, MapPin, Timer } from 'lucide-react';
import WeekRing from '@/Components/WeekRing';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { formatDate, formatDateTime } from '@/lib/format';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

interface Props {
    babySize: { fruit: string; emoji: string } | null;
    nextAppointment: { id: number; title: string; type: string; location: string | null; datetime: string } | null;
}

export default function Dashboard({ babySize, nextAppointment }: Props) {
    const t = useT();
    const { pregnancy, auth, sharing } = usePage<PageProps>().props;
    if (!pregnancy) return null;

    const isPartner = sharing?.role === 'partner';

    const firstName = auth.user?.name.split(' ')[0] ?? '';

    return (
        <>
            <Head title={t('nav.home')} />

            <h1 className="mb-4 text-xl font-extrabold md:text-2xl">{t('dashboard.greeting', { name: firstName })}</h1>

            {isPartner && (
                <p className="mb-4 rounded-2xl bg-secondary p-3 text-sm font-semibold text-secondary-foreground">
                    💜 {t('partner.shared_with_you', { name: sharing?.ownerName })}
                    {!sharing?.canHealth && <span className="mt-1 block text-xs font-normal">{t('partner.health_off', { name: sharing?.ownerName })}</span>}
                </p>
            )}

            {/* Hero */}
            <motion.section
                initial={{ opacity: 0, scale: 0.97 }}
                animate={{ opacity: 1, scale: 1 }}
                aria-label={t('dashboard.week', { weeks: pregnancy.weeks, days: pregnancy.days })}
                className="flex flex-col items-center rounded-3xl bg-gradient-to-br from-blush via-peach to-lavender p-6 shadow-soft"
            >
                <WeekRing pregnancy={pregnancy} />

                <div className="mt-5 flex flex-wrap justify-center gap-2">
                    <Badge variant="lavender">{t(`trimester.${pregnancy.trimester}`)}</Badge>
                    <Badge variant="peach">
                        {pregnancy.overdue_days > 0
                            ? t('dashboard.overdue', { days: pregnancy.overdue_days })
                            : t('dashboard.days_left', { days: pregnancy.days_left })}
                    </Badge>
                </div>
                <p className="mt-2 text-sm font-semibold text-foreground/80">{t('dashboard.edd', { date: formatDate(pregnancy.edd_date) })}</p>

                {babySize && (
                    <Link href="/minggu" className="mt-4 flex min-h-14 items-center gap-3 rounded-2xl bg-card/80 px-4 py-3 shadow-soft transition-transform active:scale-[0.98] motion-reduce:active:scale-100">
                        <span className="text-4xl" aria-hidden="true">{babySize.emoji}</span>
                        <div className="flex-1">
                            <p className="font-bold">{t('dashboard.size_like', { fruit: babySize.fruit })}</p>
                            <p className="text-sm text-muted-foreground">
                                {pregnancy.baby_nickname ? t('dashboard.baby_of', { name: pregnancy.baby_nickname }) : t('dashboard.read_more')}
                            </p>
                        </div>
                        <ChevronRight className="size-5 text-muted-foreground" aria-hidden="true" />
                    </Link>
                )}
            </motion.section>

            {/* Next appointment */}
            <section className="mt-5" aria-labelledby="next-appt">
                <div className="mb-2 flex items-center justify-between">
                    <h2 id="next-appt" className="text-lg font-bold">{t('dashboard.next_appointment')}</h2>
                    <Link href="/temujanji" className="flex min-h-11 items-center text-sm font-bold text-primary">{t('dashboard.view_all')}</Link>
                </div>
                {nextAppointment ? (
                    <Link href="/temujanji" className="block">
                        <Card className="flex items-center gap-4 transition-transform active:scale-[0.98] motion-reduce:active:scale-100">
                            <div className="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-secondary text-2xl" aria-hidden="true">🩺</div>
                            <div className="min-w-0 flex-1">
                                <p className="truncate font-bold">{nextAppointment.title}</p>
                                <p className="text-sm text-muted-foreground">{formatDateTime(nextAppointment.datetime)}</p>
                                {nextAppointment.location && (
                                    <p className="flex items-center gap-1 truncate text-sm text-muted-foreground"><MapPin className="size-3.5 shrink-0" aria-hidden="true" />{nextAppointment.location}</p>
                                )}
                            </div>
                            <ChevronRight className="size-5 text-muted-foreground" aria-hidden="true" />
                        </Card>
                    </Link>
                ) : (
                    <Card className="flex items-center gap-4">
                        <div className="text-4xl" aria-hidden="true">📅</div>
                        <div className="flex-1">
                            <p className="font-semibold">{t('dashboard.no_appointment')}</p>
                            <Link href="/temujanji" className="mt-1 inline-flex min-h-11 items-center gap-1 text-sm font-bold text-primary">
                                <CalendarPlus className="size-4" aria-hidden="true" />{t('dashboard.add_appointment')}
                            </Link>
                        </div>
                    </Card>
                )}
            </section>

            {/* Quick log */}
            {sharing?.canHealth !== false && (
                <Button asChild size="lg" className="mt-5 h-16 w-full justify-start gap-4 px-5">
                    <Link href="/log/baru">
                        <ClipboardPlus className="size-7" aria-hidden="true" />
                        <span className="text-left">
                            <span className="block text-lg leading-tight font-extrabold">{t('dashboard.quick_log')}</span>
                            <span className="block text-sm font-medium opacity-90">{t('dashboard.quick_log_hint')}</span>
                        </span>
                    </Link>
                </Button>
            )}

            {sharing?.role === 'owner' && sharing.partnerCount === 0 && (
                <Link href="/pasangan" className="mt-5 block">
                    <Card className="flex items-center gap-4 bg-peach transition-transform active:scale-[0.98] motion-reduce:active:scale-100">
                        <span className="text-3xl" aria-hidden="true">💑</span>
                        <div className="flex-1">
                            <p className="font-bold">{t('partner.dashboard_invite_title')}</p>
                            <p className="text-sm text-muted-foreground">{t('partner.dashboard_invite_body')}</p>
                        </div>
                        <ChevronRight className="size-5 text-muted-foreground" aria-hidden="true" />
                    </Card>
                </Link>
            )}

            {/* Tool shortcuts */}
            <section className="mt-5" aria-labelledby="tools-heading">
                <h2 id="tools-heading" className="mb-2 text-lg font-bold">{t('dashboard.tools')}</h2>
                <div className="grid grid-cols-2 gap-3">
                    <Link href="/alat/sepakan" className="block">
                        <Card className="h-full bg-blush transition-transform active:scale-[0.97] motion-reduce:active:scale-100">
                            <Baby className="mb-3 size-8 text-primary" aria-hidden="true" />
                            <p className="font-bold">{t('dashboard.kick_counter')}</p>
                            <p className="text-sm text-muted-foreground">{t('dashboard.kick_hint')}</p>
                        </Card>
                    </Link>
                    <Link href="/alat/kontraksi" className="block">
                        <Card className="h-full bg-lavender transition-transform active:scale-[0.97] motion-reduce:active:scale-100">
                            <Timer className="mb-3 size-8 text-secondary-foreground" aria-hidden="true" />
                            <p className="font-bold">{t('dashboard.contraction_timer')}</p>
                            <p className="text-sm text-muted-foreground">{t('dashboard.contraction_hint')}</p>
                        </Card>
                    </Link>
                </div>
            </section>
        </>
    );
}
