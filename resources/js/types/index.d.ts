export interface User {
    id: number;
    name: string;
    email: string;
}

export interface PregnancySummary {
    id: number;
    baby_nickname: string | null;
    edd_source: 'lmp' | 'doctor';
    lmp_date: string;
    edd_date: string;
    gestational_days: number;
    weeks: number;
    days: number;
    trimester: 1 | 2 | 3;
    days_left: number;
    overdue_days: number;
    progress: number;
    content_week: number;
    is_term: boolean;
}

export interface Sharing {
    role: 'owner' | 'partner';
    /** may use health logs (always true for the mother) */
    canHealth: boolean;
    ownerName: string | null;
    partnerCount: number;
    shareId?: number;
}

export interface SharedConfig {
    health: {
        bp_systolic: number;
        bp_diastolic: number;
        sugar_fasting: number;
        sugar_post_meal: number;
    };
    kicks: { target: number; window_minutes: number };
    contractions: {
        max_interval_seconds: number;
        min_duration_seconds: number;
        min_span_seconds: number;
        min_contractions: number;
    };
    emergencyNumber: string;
    vapidPublicKey: string | null;
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: { user: User | null };
    pregnancy: PregnancySummary | null;
    sharing: Sharing | null;
    locale: string;
    translations: Record<string, unknown>;
    flash: { success?: string | null; error?: string | null; alerts?: string[] };
    config: SharedConfig;
};
