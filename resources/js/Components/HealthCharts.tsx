import { usePage } from '@inertiajs/react';
import { useMemo, useState, type ReactNode } from 'react';
import { CartesianGrid, Line, LineChart, ReferenceLine, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import { Card } from '@/Components/ui/card';
import { formatDate } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { PageProps } from '@/types';

export interface SeriesPoint {
    id: number;
    logged_at: string;
    weight_kg: number | null;
    systolic: number | null;
    diastolic: number | null;
    blood_sugar_mmol: number | null;
    sugar_context: 'puasa' | 'selepas_makan' | null;
}

type Range = '7' | '30' | 'all';
const RANGES: Range[] = ['7', '30', 'all'];
const DAY = 86_400_000;

const shortDate = (ts: number) => formatDate(new Date(ts), { day: 'numeric', month: 'short', year: undefined });

interface LegendItem { color: string; label: string; dashed?: boolean }

function Legend({ items }: { items: LegendItem[] }) {
    if (items.length < 2) return null; // a single series is named by the chart title
    return (
        <ul className="mb-2 flex flex-wrap gap-x-4 gap-y-1 text-xs font-semibold text-foreground">
            {items.map((i) => (
                <li key={i.label} className="flex items-center gap-1.5">
                    <span aria-hidden="true" className="h-0.5 w-4 rounded-full" style={{ background: i.color, height: 3 }} />
                    {i.label}
                </li>
            ))}
        </ul>
    );
}

function TooltipBox({ active, payload, unit }: { active?: boolean; payload?: { payload: { t: number }; name?: string; value?: number; color?: string }[]; unit: Record<string, string> }) {
    if (!active || !payload?.length) return null;
    const ts = payload[0].payload.t;
    return (
        <div className="rounded-xl border border-border bg-card px-3 py-2 text-xs shadow-soft">
            <p className="mb-1 font-bold text-foreground">{formatDate(new Date(ts), { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit', year: undefined })}</p>
            {payload.filter((p) => p.value != null).map((p) => (
                <p key={p.name} className="flex items-center gap-1.5 text-muted-foreground">
                    <span aria-hidden="true" className="size-2 rounded-full" style={{ background: p.color }} />
                    <span>{p.name}:</span>
                    <span className="font-bold text-foreground">{p.value} {unit[p.name ?? ''] ?? ''}</span>
                </p>
            ))}
        </div>
    );
}

interface ChartCardProps {
    title: string;
    legend: LegendItem[];
    empty: boolean;
    children: ReactNode;
    table: { headers: string[]; rows: (string | number)[][] };
}

function ChartCard({ title, legend, empty, children, table }: ChartCardProps) {
    const t = useT();
    return (
        <Card>
            <h3 className="mb-2 font-bold">{title}</h3>
            <Legend items={legend} />
            {empty ? (
                <p className="py-10 text-center text-sm text-muted-foreground">{t('health.no_data_chart')}</p>
            ) : (
                <div className="h-56 w-full" role="img" aria-label={title}>{children}</div>
            )}
            {!empty && (
                <details className="mt-2 text-sm">
                    <summary className="flex min-h-11 cursor-pointer items-center font-semibold text-primary">{t('health.view_table')}</summary>
                    <div className="max-h-56 overflow-auto">
                        <table className="w-full text-left text-xs">
                            <thead><tr>{table.headers.map((h) => <th key={h} className="py-1 pr-3 font-bold">{h}</th>)}</tr></thead>
                            <tbody>{table.rows.map((r, i) => <tr key={i} className="border-t border-border">{r.map((c, j) => <td key={j} className="py-1 pr-3">{c}</td>)}</tr>)}</tbody>
                        </table>
                    </div>
                </details>
            )}
        </Card>
    );
}

const axisProps = {
    tick: { fill: 'var(--chart-muted)', fontSize: 11 },
    tickLine: false,
    axisLine: { stroke: 'var(--chart-axis)' },
} as const;

export default function HealthCharts({ series }: { series: SeriesPoint[] }) {
    const t = useT();
    const cfg = usePage<PageProps>().props.config.health;
    const [range, setRange] = useState<Range>('30');

    const data = useMemo(() => {
        const cutoff = range === 'all' ? 0 : Date.now() - Number(range) * DAY;
        return series
            .map((p) => ({ ...p, t: new Date(p.logged_at).getTime() }))
            .filter((p) => p.t >= cutoff);
    }, [series, range]);

    const weight = data.filter((p) => p.weight_kg != null).map((p) => ({ t: p.t, [t('health.weight')]: p.weight_kg }));
    const bp = data.filter((p) => p.systolic != null && p.diastolic != null)
        .map((p) => ({ t: p.t, [t('health.systolic_short')]: p.systolic, [t('health.diastolic_short')]: p.diastolic }));
    const sugarFasting = t('health.fasting');
    const sugarPost = t('health.post_meal');
    const sugar = data.filter((p) => p.blood_sugar_mmol != null)
        .map((p) => ({ t: p.t, [sugarFasting]: p.sugar_context === 'puasa' ? p.blood_sugar_mmol : null, [sugarPost]: p.sugar_context === 'selepas_makan' ? p.blood_sugar_mmol : null }));

    const xAxis = (rows: { t: number }[]) => (
        <XAxis dataKey="t" type="number" scale="time" domain={['dataMin', 'dataMax']} tickFormatter={shortDate} {...axisProps}
            padding={{ left: 12, right: 12 }} tickCount={rows.length > 1 ? 4 : 1} />
    );
    const dot = (color: string) => ({ r: 4, fill: color, stroke: 'var(--card)', strokeWidth: 2 });
    const refLabel = (value: string) => ({ value, position: 'insideTopRight' as const, fill: 'var(--chart-critical)', fontSize: 11, fontWeight: 700 });

    return (
        <section aria-labelledby="trends-heading" className="space-y-3">
            <div className="flex items-center justify-between gap-3">
                <h2 id="trends-heading" className="text-lg font-bold">{t('health.trends')}</h2>
                <div role="tablist" aria-label={t('health.range_label')} className="flex gap-1 rounded-2xl bg-muted p-1">
                    {RANGES.map((r) => (
                        <button key={r} type="button" role="tab" aria-selected={range === r} onClick={() => setRange(r)}
                            className={cn('min-h-11 rounded-xl px-3 text-sm font-bold transition-colors', range === r ? 'bg-card text-primary shadow-soft' : 'text-muted-foreground')}>
                            {t(`health.range_${r}`)}
                        </button>
                    ))}
                </div>
            </div>

            <ChartCard title={`${t('health.weight')} (${t('health.unit_kg')})`} legend={[]} empty={weight.length === 0}
                table={{ headers: [t('health.date'), t('health.weight')], rows: weight.map((w) => [formatDate(new Date(w.t as number)), w[t('health.weight')] as number]) }}>
                <ResponsiveContainer>
                    <LineChart data={weight} margin={{ top: 8, right: 8, bottom: 0, left: -12 }}>
                        <CartesianGrid stroke="var(--chart-grid)" strokeWidth={1} vertical={false} />
                        {xAxis(weight)}
                        <YAxis {...axisProps} width={44} domain={['dataMin - 1', 'dataMax + 1']} tickFormatter={(v: number) => String(Math.round(v))} />
                        <Tooltip cursor={{ stroke: 'var(--chart-axis)' }} content={<TooltipBox unit={{ [t('health.weight')]: t('health.unit_kg') }} />} />
                        <Line type="monotone" dataKey={t('health.weight')} stroke="var(--series-1)" strokeWidth={2} dot={dot('var(--series-1)')} activeDot={{ r: 6 }} />
                    </LineChart>
                </ResponsiveContainer>
            </ChartCard>

            <ChartCard title={`${t('health.bp')} (${t('health.unit_mmhg')})`} empty={bp.length === 0}
                legend={[{ color: 'var(--series-2)', label: t('health.systolic_short') }, { color: 'var(--series-3)', label: t('health.diastolic_short') }, { color: 'var(--chart-critical)', label: t('health.threshold', { value: `${cfg.bp_systolic}/${cfg.bp_diastolic}` }), dashed: true }]}
                table={{ headers: [t('health.date'), t('health.systolic_short'), t('health.diastolic_short')], rows: bp.map((r) => [formatDate(new Date(r.t)), r[t('health.systolic_short')] as number, r[t('health.diastolic_short')] as number]) }}>
                <ResponsiveContainer>
                    <LineChart data={bp} margin={{ top: 8, right: 8, bottom: 0, left: -12 }}>
                        <CartesianGrid stroke="var(--chart-grid)" strokeWidth={1} vertical={false} />
                        {xAxis(bp)}
                        <YAxis {...axisProps} width={44} domain={[(min: number) => Math.floor(Math.min(min, 60) - 5), (max: number) => Math.ceil(Math.max(max, cfg.bp_systolic) + 8)]} />
                        <ReferenceLine y={cfg.bp_systolic} stroke="var(--chart-critical)" strokeDasharray="5 4" strokeWidth={1.5} label={refLabel(String(cfg.bp_systolic))} />
                        <ReferenceLine y={cfg.bp_diastolic} stroke="var(--chart-critical)" strokeDasharray="5 4" strokeWidth={1.5} label={refLabel(String(cfg.bp_diastolic))} />
                        <Tooltip cursor={{ stroke: 'var(--chart-axis)' }} content={<TooltipBox unit={{ [t('health.systolic_short')]: 'mmHg', [t('health.diastolic_short')]: 'mmHg' }} />} />
                        <Line type="monotone" dataKey={t('health.systolic_short')} stroke="var(--series-2)" strokeWidth={2} dot={dot('var(--series-2)')} activeDot={{ r: 6 }} />
                        <Line type="monotone" dataKey={t('health.diastolic_short')} stroke="var(--series-3)" strokeWidth={2} dot={dot('var(--series-3)')} activeDot={{ r: 6 }} />
                    </LineChart>
                </ResponsiveContainer>
            </ChartCard>

            <ChartCard title={`${t('health.sugar')} (${t('health.unit_mmol')})`} empty={sugar.length === 0}
                legend={[{ color: 'var(--series-5)', label: sugarFasting }, { color: 'var(--series-6)', label: sugarPost }, { color: 'var(--chart-critical)', label: `${t('health.threshold', { value: cfg.sugar_fasting })} / ${cfg.sugar_post_meal}`, dashed: true }]}
                table={{ headers: [t('health.date'), t('health.sugar_context'), t('health.sugar')], rows: sugar.map((r) => [formatDate(new Date(r.t)), r[sugarFasting] != null ? sugarFasting : sugarPost, (r[sugarFasting] ?? r[sugarPost]) as number]) }}>
                <ResponsiveContainer>
                    <LineChart data={sugar} margin={{ top: 8, right: 8, bottom: 0, left: -12 }}>
                        <CartesianGrid stroke="var(--chart-grid)" strokeWidth={1} vertical={false} />
                        {xAxis(sugar)}
                        <YAxis {...axisProps} width={44} domain={[0, (max: number) => Math.ceil(Math.max(max, cfg.sugar_post_meal) + 1)]} />
                        <ReferenceLine y={cfg.sugar_fasting} stroke="var(--chart-critical)" strokeDasharray="5 4" strokeWidth={1.5} label={refLabel(String(cfg.sugar_fasting))} />
                        <ReferenceLine y={cfg.sugar_post_meal} stroke="var(--chart-critical)" strokeDasharray="5 4" strokeWidth={1.5} label={refLabel(String(cfg.sugar_post_meal))} />
                        <Tooltip cursor={{ stroke: 'var(--chart-axis)' }} content={<TooltipBox unit={{ [sugarFasting]: 'mmol/L', [sugarPost]: 'mmol/L' }} />} />
                        <Line type="monotone" connectNulls dataKey={sugarFasting} stroke="var(--series-5)" strokeWidth={2} dot={dot('var(--series-5)')} activeDot={{ r: 6 }} />
                        <Line type="monotone" connectNulls dataKey={sugarPost} stroke="var(--series-6)" strokeWidth={2} dot={dot('var(--series-6)')} activeDot={{ r: 6 }} />
                    </LineChart>
                </ResponsiveContainer>
            </ChartCard>
        </section>
    );
}
