import type { ComponentProps, ReactNode } from 'react';
import { Input } from '@/Components/ui/input';
import { FieldError, Label } from '@/Components/ui/label';

interface FieldProps extends Omit<ComponentProps<'input'>, 'id'> {
    id: string;
    label: ReactNode;
    error?: string;
    hint?: ReactNode;
}

/** Label + input + hint + error, with proper aria wiring. */
export default function Field({ id, label, error, hint, className, ...props }: FieldProps) {
    const describedBy = [error ? `${id}-error` : null, hint ? `${id}-hint` : null].filter(Boolean).join(' ') || undefined;

    return (
        <div className={className}>
            <Label htmlFor={id}>{label}</Label>
            <Input id={id} name={id} aria-invalid={!!error} aria-describedby={describedBy} {...props} />
            {hint && (
                <p id={`${id}-hint`} className="mt-1.5 text-sm text-muted-foreground">
                    {hint}
                </p>
            )}
            <FieldError id={`${id}-error`} message={error} />
        </div>
    );
}
