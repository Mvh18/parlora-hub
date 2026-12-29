import { Clock } from 'lucide-react';

/**
 * A neutral state for what cannot be answered yet: a dictation without its
 * audio. Skip moves on.
 */
export function UnavailableExercise({
    title,
    body,
}: {
    title: string;
    body: string;
}) {
    return (
        <div
            role="note"
            className="flex items-start gap-3 rounded-card border border-dashed border-border bg-canvas p-5"
        >
            <Clock
                aria-hidden="true"
                className="mt-0.5 size-5 shrink-0 text-ink-muted"
            />
            <div className="flex flex-col gap-1">
                <p className="font-semibold text-ink">{title}</p>
                <p className="text-body-sm text-ink-secondary">{body}</p>
            </div>
        </div>
    );
}
