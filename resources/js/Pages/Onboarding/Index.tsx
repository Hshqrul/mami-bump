import { Head, useForm } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import { CalendarDays, Stethoscope } from 'lucide-react';
import { FormEventHandler, useState } from 'react';
import Field from '@/Components/Field';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { FieldError, Label } from '@/Components/ui/label';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Source = 'lmp' | 'doctor';

export default function OnboardingIndex() {
    const t = useT();
    const [step, setStep] = useState(1);
    const { data, setData, post, processing, errors } = useForm({
        source: 'lmp' as Source,
        date: '',
        baby_nickname: '',
        accept_disclaimer: false,
    });

    const today = new Date().toISOString().slice(0, 10);
    const canContinue = data.date !== '' && data.accept_disclaimer;

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('onboarding.store'), {
            // Jump back to the step that holds the invalid field.
            onError: (errs) => setStep(errs.source || errs.date || errs.accept_disclaimer ? 1 : 2),
        });
    };

    const methods: { value: Source; icon: typeof CalendarDays; label: string }[] = [
        { value: 'lmp', icon: CalendarDays, label: t('onboarding.method_lmp') },
        { value: 'doctor', icon: Stethoscope, label: t('onboarding.method_doctor') },
    ];

    return (
        <>
            <Head title={t('onboarding.welcome')} />

            {/* progress dots */}
            <div className="mb-6" role="group" aria-label={t('onboarding.step', { current: step, total: 3 })}>
                <div className="flex gap-2" aria-hidden="true">
                    {[1, 2, 3].map((n) => (
                        <span key={n} className={cn('h-1.5 flex-1 rounded-full transition-colors', n <= step ? 'bg-primary' : 'bg-input')} />
                    ))}
                </div>
                <p className="mt-2 text-sm font-semibold text-muted-foreground">{t('onboarding.step', { current: step, total: 3 })}</p>
            </div>

            <form onSubmit={submit}>
                <AnimatePresence mode="wait" initial={false}>
                    {step === 1 && (
                        <motion.div key="s1" initial={{ opacity: 0, x: 24 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -24 }} className="space-y-5">
                            <div>
                                <h1 className="text-2xl font-extrabold">{t('onboarding.step1_title')}</h1>
                                <p className="mt-1 text-muted-foreground">{t('onboarding.step1_help')}</p>
                            </div>

                            <fieldset className="space-y-3">
                                <legend className="sr-only">{t('onboarding.step1_title')}</legend>
                                {methods.map(({ value, icon: Icon, label }) => (
                                    <label
                                        key={value}
                                        className={cn(
                                            'flex min-h-16 cursor-pointer items-center gap-3 rounded-2xl border-2 bg-card p-4 font-semibold transition-colors has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-ring',
                                            data.source === value ? 'border-primary bg-blush' : 'border-input',
                                        )}
                                    >
                                        <input type="radio" name="source" value={value} checked={data.source === value} onChange={() => setData({ ...data, source: value, date: '' })} className="sr-only" />
                                        <Icon className="size-6 shrink-0 text-primary" aria-hidden="true" />
                                        {label}
                                    </label>
                                ))}
                            </fieldset>

                            <Field
                                id="date"
                                type="date"
                                label={data.source === 'lmp' ? t('onboarding.lmp_label') : t('onboarding.edd_label')}
                                hint={data.source === 'lmp' ? t('onboarding.lmp_hint') : t('onboarding.edd_hint')}
                                value={data.date}
                                {...(data.source === 'lmp' ? { max: today } : { min: today })}
                                onChange={(e) => setData('date', e.target.value)}
                                error={errors.date || errors.source}
                                required
                            />

                            <div className="rounded-2xl bg-secondary p-4 text-secondary-foreground">
                                <p className="font-bold">🩺 {t('onboarding.disclaimer_title')}</p>
                                <p className="mt-1 text-sm leading-relaxed">{t('onboarding.disclaimer_body')}</p>
                                <label className="mt-3 flex cursor-pointer items-start gap-3 text-sm font-semibold">
                                    <Checkbox checked={data.accept_disclaimer} onCheckedChange={(v) => setData('accept_disclaimer', v === true)} />
                                    <span>{t('onboarding.disclaimer_accept')}</span>
                                </label>
                                <FieldError message={errors.accept_disclaimer} />
                            </div>

                            <Button type="button" size="lg" className="w-full" disabled={!canContinue} onClick={() => setStep(2)}>
                                {t('common.continue')}
                            </Button>
                        </motion.div>
                    )}

                    {step === 2 && (
                        <motion.div key="s2" initial={{ opacity: 0, x: 24 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -24 }} className="space-y-5">
                            <div>
                                <h1 className="text-2xl font-extrabold">{t('onboarding.step2_title')}</h1>
                                <p className="mt-1 text-muted-foreground">{t('onboarding.step2_help')}</p>
                            </div>
                            <div className="text-center text-6xl" aria-hidden="true">👶</div>
                            <Field
                                id="baby_nickname"
                                label={`${t('onboarding.nickname_label')} (${t('common.optional')})`}
                                placeholder={t('onboarding.nickname_placeholder')}
                                maxLength={40}
                                value={data.baby_nickname}
                                onChange={(e) => setData('baby_nickname', e.target.value)}
                                error={errors.baby_nickname}
                                autoFocus
                            />
                            <div className="flex gap-3">
                                <Button type="button" variant="outline" size="lg" onClick={() => setStep(1)}>{t('common.back')}</Button>
                                <Button type="submit" size="lg" className="flex-1" disabled={processing}>{t('common.continue')}</Button>
                            </div>
                        </motion.div>
                    )}
                </AnimatePresence>
            </form>
            <Label className="sr-only">{t('onboarding.welcome')}</Label>
        </>
    );
}
