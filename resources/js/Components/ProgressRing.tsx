import { motion, useReducedMotion } from 'framer-motion';
import type { ReactNode } from 'react';

interface Props {
    /** 0–100 */
    value: number;
    size?: number;
    stroke?: number;
    label: string;
    children?: ReactNode;
}

/** Circular progress ring with centred content. */
export default function ProgressRing({ value, size = 200, stroke = 14, label, children }: Props) {
    const reduce = useReducedMotion();
    const r = (size - stroke) / 2;
    const c = 2 * Math.PI * r;
    const clamped = Math.max(0, Math.min(100, value));

    return (
        <div
            className="relative"
            style={{ width: size, height: size }}
            role="progressbar"
            aria-valuemin={0}
            aria-valuemax={100}
            aria-valuenow={Math.round(clamped)}
            aria-label={label}
        >
            <svg width={size} height={size} viewBox={`0 0 ${size} ${size}`} className="-rotate-90" aria-hidden="true">
                <defs>
                    <linearGradient id="ring-gradient" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0%" stopColor="#f59ab2" />
                        <stop offset="100%" stopColor="#c2476b" />
                    </linearGradient>
                </defs>
                <circle cx={size / 2} cy={size / 2} r={r} fill="none" strokeWidth={stroke} className="stroke-blush" />
                <motion.circle
                    cx={size / 2}
                    cy={size / 2}
                    r={r}
                    fill="none"
                    strokeWidth={stroke}
                    strokeLinecap="round"
                    stroke="url(#ring-gradient)"
                    strokeDasharray={c}
                    initial={{ strokeDashoffset: reduce ? c * (1 - clamped / 100) : c }}
                    animate={{ strokeDashoffset: c * (1 - clamped / 100) }}
                    transition={{ duration: reduce ? 0 : 1.1, ease: 'easeOut' }}
                />
            </svg>
            <div className="absolute inset-0 flex flex-col items-center justify-center px-6 text-center">{children}</div>
        </div>
    );
}
