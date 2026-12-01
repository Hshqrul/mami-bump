import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, Trash2 } from 'lucide-react';
import { FormEventHandler } from 'react';
import HealthAlert from '@/Components/HealthAlert';
import MedicalDisclaimer from '@/Components/MedicalDisclaimer';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { Input, Textarea } from '@/Components/ui/input';
import { FieldError, Label } from '@/Components/ui/label';
import { evaluateAlerts, MOOD_EMOJI } from '@/lib/health';
import { haptic } from '@/lib/haptics';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { PageProps } from '@/types';

interface Log {
    id: number;
    logged_at_local: string;
    weight_kg: number | null;
    systolic: number | null;
    diastolic: number | null;
    blood_sugar_mmol: number | null;
    sugar_context: string | null;
    symptoms: string[];
    mood: number | null;
    notes: string | null;
    added_by: string | null;
    can_delete: boolean;
}

const pad = (n: number) => String(n).padStart(2, '0');
function nowLocal(): string {
    const d = new Date();
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}
const str = (v: number | null | undefined) => (v == null ? '' : String(v));
const num = (v: string) => (v.trim() === '' || Number.isNaN(Number(v)) ? null : Number(v));

/** Big-input numeric field with unit. */
function BigNumber({ id, label, unit, value, onChange, error, inputMode = 'numeric', placeholder }: {
    id: string; label: string; unit: string; value: string; onChange: (v: string) => void; error?: string;
    inputMode?: 'numeric' | 'decimal'; placeholder?: string;
}) {
    return (
        <div>
            <Label htmlFor={id}>{label}</Label>
            <div className="relative">
                <Input id={id} name={id} inputMode={inputMode} pattern={inputMode === 'decimal' ? '[0-9]*[.,]?[0-9]*' : '[0-9]*'} autoComplete="off"
                    placeholder={placeholder} value={value} aria-invalid={!!error}
                    onChange={(e) => onChange(e.target.value.replace(',', '.'))}
                    className="h-16 pr-16 text-2xl font-extrabold" />
                <span className="pointer-events-none absolute inset-y-0 right-4 flex items-center text-sm font-semibold text-muted-foreground">{unit}</span>
            </div>
            <FieldError message={error} />
        </div>
    );
}

export default function HealthLogForm({ log, symptoms }: { log: Log | null; symptoms: string[] }) {
    const t = useT();
    const cfg = usePage<PageProps>().props.config.health;

    const form = useForm({
        logged_at: log?.logged_at_local ?? nowLocal(),
        weight_kg: str(log?.weight_kg),
        systolic: str(log?.systolic),
        diastolic: str(log?.diastolic),
        blood_sugar_mmol: str(log?.blood_sugar_mmol),
        sugar_context: log?.sugar_context ?? 'puasa',
        symptoms: log?.symptoms ?? ([] as string[]),
        mood: log?.mood ?? (null as number | null),
        notes: log?.notes ?? '',
    });
    const { data, setData, errors } = form;

    const liveAlerts = evaluateAlerts(cfg, {
        systolic: num(data.systolic), diastolic: num(data.diastolic),
        sugar: num(data.blood_sugar_mmol), context: data.sugar_context,
    });

    const toggleSymptom = (key: string) => {
        haptic.tap();
        setData('symptoms', data.symptoms.includes(key) ? data.symptoms.filter((s) => s !== key) : [...data.symptoms, key]);
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        form.transform((d) => ({
            ...d,
            // Empty strings -> null so optional metrics are skipped.
            weight_kg: d.weight_kg || null, systolic: d.systolic || null, diastolic: d.diastolic || null,
            blood_sugar_mmol: d.blood_sugar_mmol || null, sugar_context: d.blood_sugar_mmol ? d.sugar_context : null,
        }));
        if (log) form.put(route('health-logs.update', log.id));
        else form.post(route('health-logs.store'));
    };

    const remove = () => {
        if (log && window.confirm(t('health.delete_confirm'))) router.delete(route('health-logs.destroy', log.id));
    };

    return (
        <>
            <Head title={log ? t('health.edit') : t('health.new')} />

            <div className="mb-4 flex items-center gap-2">
                <Button asChild variant="ghost" size="icon" aria-label={t('common.back')}>
                    <Link href="/log"><ArrowLeft className="size-6" aria-hidden="true" /></Link>
                </Button>
                <h1 className="text-2xl font-extrabold">{log ? t('health.edit') : t('health.new')}</h1>
            </div>

            <form onSubmit={submit} className="space-y-4">
                <BigNumber id="weight_kg" label={t('health.weight_label')} unit={t('health.unit_kg')} inputMode="decimal" placeholder="62.5"
                    value={data.weight_kg} onChange={(v) => setData('weight_kg', v)} error={errors.weight_kg} />

                <Card className="space-y-3">
                    <p className="font-bold">{t('health.bp')}</p>
                    <div className="grid grid-cols-2 gap-3">
                        <BigNumber id="systolic" label={t('health.systolic')} unit="mmHg" placeholder="120" value={data.systolic} onChange={(v) => setData('systolic', v)} error={errors.systolic} />
                        <BigNumber id="diastolic" label={t('health.diastolic')} unit="mmHg" placeholder="80" value={data.diastolic} onChange={(v) => setData('diastolic', v)} error={errors.diastolic} />
                    </div>
                </Card>

                <Card className="space-y-3">
                    <BigNumber id="blood_sugar_mmol" label={t('health.sugar_label')} unit="mmol/L" inputMode="decimal" placeholder="4.8"
                        value={data.blood_sugar_mmol} onChange={(v) => setData('blood_sugar_mmol', v)} error={errors.blood_sugar_mmol} />
                    <div role="radiogroup" aria-label={t('health.sugar_context')} className="grid grid-cols-2 gap-2">
                        {([['puasa', 'health.fasting'], ['selepas_makan', 'health.post_meal']] as const).map(([value, key]) => (
                            <button key={value} type="button" role="radio" aria-checked={data.sugar_context === value} onClick={() => setData('sugar_context', value)}
                                className={cn('min-h-12 rounded-2xl border-2 text-sm font-bold transition-colors', data.sugar_context === value ? 'border-primary bg-blush text-primary' : 'border-input')}>
                                {t(key)}
                            </button>
                        ))}
                    </div>
                    <FieldError message={errors.sugar_context} />
                </Card>

                <HealthAlert codes={liveAlerts} />

                <Card>
                    <p className="mb-3 font-bold">{t('health.symptoms')}</p>
                    <div className="flex flex-wrap gap-2">
                        {symptoms.map((s) => {
                            const on = data.symptoms.includes(s);
                            return (
                                <button key={s} type="button" aria-pressed={on} onClick={() => toggleSymptom(s)}
                                    className={cn('min-h-11 rounded-full border-2 px-4 text-sm font-semibold transition-colors active:scale-95 motion-reduce:active:scale-100', on ? 'border-primary bg-primary text-primary-foreground' : 'border-input bg-card')}>
                                    {t(`health.symptom_list.${s}`)}
                                </button>
                            );
                        })}
                    </div>
                    <p className="mt-3 text-xs text-muted-foreground">{t('health.symptom_note')}</p>
                    <FieldError message={errors.symptoms} />
                </Card>

                <Card>
                    <p className="mb-3 font-bold" id="mood-label">{t('health.mood')}</p>
                    <div role="radiogroup" aria-labelledby="mood-label" className="grid grid-cols-5 gap-2">
                        {MOOD_EMOJI.map((emoji, i) => {
                            const value = i + 1;
                            const on = data.mood === value;
                            return (
                                <button key={value} type="button" role="radio" aria-checked={on} aria-label={t(`health.moods.${value}`)}
                                    onClick={() => { haptic.tap(); setData('mood', on ? null : value); }}
                                    className={cn('flex h-16 items-center justify-center rounded-2xl border-2 text-3xl transition-all active:scale-90 motion-reduce:active:scale-100', on ? 'scale-105 border-primary bg-blush' : 'border-input bg-card')}>
                                    <span aria-hidden="true">{emoji}</span>
                                </button>
                            );
                        })}
                    </div>
                </Card>

                <div>
                    <Label htmlFor="logged_at">{t('health.logged_at')}</Label>
                    <Input id="logged_at" type="datetime-local" value={data.logged_at} max={nowLocal()} onChange={(e) => setData('logged_at', e.target.value)} aria-invalid={!!errors.logged_at} />
                    <FieldError message={errors.logged_at} />
                </div>

                <div>
                    <Label htmlFor="notes">{t('health.notes')}</Label>
                    <Textarea id="notes" rows={3} maxLength={1000} placeholder={t('health.notes_placeholder')} value={data.notes} onChange={(e) => setData('notes', e.target.value)} />
                    <FieldError message={errors.notes} />
                </div>

                <div className="flex gap-3 pt-2">
                    {log?.can_delete && (
                        <Button type="button" variant="outline" size="icon" className="size-14 shrink-0 text-destructive" aria-label={t('health.delete')} onClick={remove}>
                            <Trash2 className="size-5" aria-hidden="true" />
                        </Button>
                    )}
                    <Button type="submit" size="lg" className="h-14 flex-1 text-lg" disabled={form.processing}>{t('common.save')}</Button>
                </div>
            </form>

            <MedicalDisclaimer />
        </>
    );
}
