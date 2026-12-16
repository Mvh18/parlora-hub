import { useId } from 'react';
import { useTrans } from '@/hooks/use-trans';
import type { ExerciseCount } from '@/types';

/**
 * "N of M exercises completed" with a progress bar. The bar is labelled by
 * the visible text, so a screen reader hears the count once.
 */
export function ExerciseProgress({
    count,
    label = 'practice.exercises_completed',
    detail,
}: {
    count: ExerciseCount;
    /** Translation key taking :answered and :total. */
    label?: string;
    /** Extra text after the count, such as "75% right". */
    detail?: string | null;
}) {
    const { t } = useTrans();
    const id = useId();
    const percentage =
        count.total > 0 ? Math.floor((100 * count.answered) / count.total) : 0;
    const text = t(label, { answered: count.answered, total: count.total });

    return (
        <div className="flex flex-col gap-2">
            <div
                role="progressbar"
                aria-labelledby={id}
                aria-valuemin={0}
                aria-valuemax={count.total}
                aria-valuenow={count.answered}
                className="h-2 overflow-hidden rounded-pill bg-accent-tint"
            >
                <div
                    className="h-full rounded-pill bg-accent-strong"
                    style={{ width: `${percentage}%` }}
                />
            </div>
            <p className="text-body-sm text-ink-muted">
                <span id={id}>{text}</span>
                {detail ? <span>{` · ${detail}`}</span> : null}
            </p>
        </div>
    );
}
