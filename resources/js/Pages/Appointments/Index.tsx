import { Head, router, useForm } from '@inertiajs/react';
import { CalendarPlus, Check, MapPin, Plus, Trash2 } from 'lucide-react';
import { FormEventHandler, useState } from 'react';
import EmptyState from '@/Components/EmptyState';
import Field from '@/Components/Field';
import PushToggle from '@/Components/PushToggle';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { Drawer, DrawerContent, DrawerDescription, DrawerTitle } from '@/Components/ui/drawer';
import { Textarea } from '@/Components/ui/input';
import { FieldError, Label } from '@/Components/ui/label';
import { Select } from '@/Components/ui/select';
import { formatDateTime } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

interface Appointment {
    id: number;
    title: string;
    type: string;
    location: string | null;
    datetime: string;
    datetime_local: string;
    notes: string | null;
    reminder_minutes_before: number | null;
    completed_at: string | null;
    added_by: string | null;
    can_delete: boolean;
}

interface Props {
    upcoming: Appointment[];
    past: Appointment[];
    types: string[];
    reminderOptions: number[];
}

const TYPE_EMOJI: Record<string, string> = {
    klinik_kesihatan: '🏥',
    'o&g': '👩‍⚕️',
    scan: '👶',
    ujian_darah: '🩸',
    mgtt: '🍬',
    lain: '📌',
};

function pad(n: number) {
    return String(n).padStart(2, '0');
}

/** Default: tomorrow 09:00, formatted for <input type="datetime-local"> in local time. */
function defaultDateTime(): string {
    const d = new Date();
    d.setDate(d.getDate() + 1);
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T09:00`;
}

export default function AppointmentsIndex({ upcoming, past, types, reminderOptions }: Props) {
    const t = useT();
    const [tab, setTab] = useState<'upcoming' | 'past'>('upcoming');
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Appointment | null>(null);

    const form = useForm({
        title: '',
        type: 'klinik_kesihatan',
        location: '',
        datetime: defaultDateTime(),
        notes: '',
        reminder_minutes_before: '60' as string,
    });

    const openNew = () => {
        setEditing(null);
        form.setData({ title: '', type: 'klinik_kesihatan', location: '', datetime: defaultDateTime(), notes: '', reminder_minutes_before: '60' });
        form.clearErrors();
        setOpen(true);
    };

    const openEdit = (a: Appointment) => {
        setEditing(a);
        form.setData({
            title: a.title,
            type: a.type,
            location: a.location ?? '',
            datetime: a.datetime_local,
            notes: a.notes ?? '',
            reminder_minutes_before: a.reminder_minutes_before === null ? '' : String(a.reminder_minutes_before),
        });
        form.clearErrors();
        setOpen(true);
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => setOpen(false) };
        if (editing) form.put(route('appointments.update', editing.id), options);
        else form.post(route('appointments.store'), options);
    };

    const toggleDone = (a: Appointment) => router.patch(route('appointments.complete', a.id), {}, { preserveScroll: true });

    const remove = () => {
        if (editing && window.confirm(t('appointments.delete_confirm'))) {
            router.delete(route('appointments.destroy', editing.id), { preserveScroll: true, onSuccess: () => setOpen(false) });
        }
    };

    const list = tab === 'upcoming' ? upcoming : past;

    return (
        <>
            <Head title={t('appointments.title')} />

            <div className="mb-4 flex items-center justify-between gap-3">
                <h1 className="text-2xl font-extrabold">{t('appointments.title')}</h1>
                <Button size="sm" onClick={openNew}><Plus className="size-5" aria-hidden="true" />{t('appointments.add')}</Button>
            </div>

            <PushToggle />

            <div role="tablist" aria-label={t('appointments.title')} className="my-4 grid grid-cols-2 gap-1 rounded-2xl bg-muted p-1">
                {(['upcoming', 'past'] as const).map((key) => (
                    <button key={key} role="tab" type="button" aria-selected={tab === key} onClick={() => setTab(key)}
                        className={cn('min-h-11 rounded-xl text-sm font-bold transition-colors', tab === key ? 'bg-card text-primary shadow-soft' : 'text-muted-foreground')}>
                        {t(`appointments.${key}`)} ({key === 'upcoming' ? upcoming.length : past.length})
                    </button>
                ))}
            </div>

            <div role="tabpanel" className="space-y-3">
                {list.length === 0 ? (
                    tab === 'upcoming' ? (
                        <EmptyState emoji="📅" title={t('appointments.empty_upcoming')} hint={t('appointments.empty_upcoming_hint')}>
                            <Button onClick={openNew}><CalendarPlus className="size-5" aria-hidden="true" />{t('appointments.add')}</Button>
                        </EmptyState>
                    ) : (
                        <EmptyState emoji="🗂️" title={t('appointments.empty_past')} />
                    )
                ) : (
                    list.map((a) => (
                        <Card key={a.id} className={cn('flex items-start gap-3 p-4', a.completed_at && 'opacity-70')}>
                            <button type="button" onClick={() => openEdit(a)} className="flex min-w-0 flex-1 items-start gap-3 rounded-xl text-left" aria-label={`${t('appointments.edit')}: ${a.title}`}>
                                <span className="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-secondary text-2xl" aria-hidden="true">{TYPE_EMOJI[a.type] ?? '📌'}</span>
                                <span className="min-w-0">
                                    <span className={cn('block truncate font-bold', a.completed_at && 'line-through')}>{a.title}</span>
                                    <span className="block text-sm text-muted-foreground">{formatDateTime(a.datetime)}</span>
                                    {a.location && <span className="flex items-center gap-1 truncate text-sm text-muted-foreground"><MapPin className="size-3.5 shrink-0" aria-hidden="true" />{a.location}</span>}
                                    <span className="mt-1 inline-block rounded-full bg-muted px-2 py-0.5 text-xs font-semibold text-muted-foreground">{t(`appointments.types.${a.type}`)}</span>
                                    {a.added_by && <span className="mt-1 ml-1 inline-block rounded-full bg-secondary px-2 py-0.5 text-xs font-semibold text-secondary-foreground">{t('partner.added_by', { name: a.added_by })}</span>}
                                </span>
                            </button>
                            <button type="button" onClick={() => toggleDone(a)} aria-pressed={!!a.completed_at}
                                aria-label={a.completed_at ? t('appointments.mark_undone') : t('appointments.mark_done')}
                                className={cn('flex size-11 shrink-0 items-center justify-center rounded-full border-2 transition-colors active:scale-95', a.completed_at ? 'border-success-foreground bg-success text-success-foreground' : 'border-input text-muted-foreground')}>
                                <Check className="size-5" aria-hidden="true" />
                            </button>
                        </Card>
                    ))
                )}
            </div>

            {/* Add / edit as a bottom sheet */}
            <Drawer open={open} onOpenChange={setOpen}>
                <DrawerContent>
                    <DrawerTitle>{editing ? t('appointments.edit') : t('appointments.new')}</DrawerTitle>
                    <DrawerDescription className="sr-only">{t('appointments.title')}</DrawerDescription>
                    <form onSubmit={submit} className="mt-4 space-y-4">
                        <Field id="title" label={t('appointments.field_title')} placeholder={t('appointments.field_title_placeholder')} maxLength={120}
                            value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} error={form.errors.title} required />

                        <div>
                            <Label htmlFor="type">{t('appointments.field_type')}</Label>
                            <Select id="type" value={form.data.type} onChange={(e) => form.setData('type', e.target.value)} aria-invalid={!!form.errors.type}>
                                {types.map((ty) => <option key={ty} value={ty}>{TYPE_EMOJI[ty]} {t(`appointments.types.${ty}`)}</option>)}
                            </Select>
                            <FieldError message={form.errors.type} />
                        </div>

                        <Field id="datetime" type="datetime-local" label={t('appointments.field_datetime')}
                            value={form.data.datetime} onChange={(e) => form.setData('datetime', e.target.value)} error={form.errors.datetime} required />

                        <Field id="location" label={t('appointments.field_location')} placeholder={t('appointments.field_location_placeholder')} maxLength={160}
                            value={form.data.location} onChange={(e) => form.setData('location', e.target.value)} error={form.errors.location} />

                        <div>
                            <Label htmlFor="reminder_minutes_before">{t('appointments.field_reminder')}</Label>
                            <Select id="reminder_minutes_before" value={form.data.reminder_minutes_before} onChange={(e) => form.setData('reminder_minutes_before', e.target.value)}>
                                <option value="">{t('appointments.reminder_none')}</option>
                                {reminderOptions.map((m) => <option key={m} value={m}>{t(`appointments.reminder_${m}`)}</option>)}
                            </Select>
                            <FieldError message={form.errors.reminder_minutes_before} />
                        </div>

                        <div>
                            <Label htmlFor="notes">{t('appointments.field_notes')}</Label>
                            <Textarea id="notes" rows={3} maxLength={1000} placeholder={t('appointments.field_notes_placeholder')}
                                value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} aria-invalid={!!form.errors.notes} />
                            <FieldError message={form.errors.notes} />
                        </div>

                        <div className="flex gap-3 pt-2">
                            {editing?.can_delete && (
                                <Button type="button" variant="outline" size="icon" className="size-12 shrink-0 text-destructive" aria-label={t('appointments.delete')} onClick={remove}>
                                    <Trash2 className="size-5" aria-hidden="true" />
                                </Button>
                            )}
                            <Button type="submit" size="lg" className="flex-1" disabled={form.processing}>{t('common.save')}</Button>
                        </div>
                    </form>
                </DrawerContent>
            </Drawer>
        </>
    );
}
