import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import type { PageProps } from '@/types';

type Params = Record<string, string | number | null | undefined>;

function lookup(tree: unknown, key: string): string | undefined {
    let node: unknown = tree;
    for (const part of key.split('.')) {
        if (node && typeof node === 'object' && part in (node as object)) {
            node = (node as Record<string, unknown>)[part];
        } else {
            return undefined;
        }
    }
    return typeof node === 'string' ? node : undefined;
}

/**
 * Translate a key from lang/{locale}/app.php, e.g. t('dashboard.week', { weeks: 24, days: 3 }).
 * Placeholders use Laravel's :name format. Missing keys render the key (easy to spot).
 */
export function translate(
    translations: Record<string, unknown>,
    key: string,
    params: Params = {},
): string {
    const raw = lookup(translations, key) ?? key;
    return raw.replace(/:([a-zA-Z_]+)/g, (match, name: string) =>
        name in params && params[name] != null ? String(params[name]) : match,
    );
}

export function useT() {
    const { translations } = usePage<PageProps>().props;
    return useCallback(
        (key: string, params?: Params) => translate(translations, key, params),
        [translations],
    );
}
