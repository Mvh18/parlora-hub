import { Check, CircleDashed, Minus, PenLine, X } from 'lucide-react';
import { segmentState, stateLine } from '@/components/exercises/results';
import type { SegmentState } from '@/components/exercises/results';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import type { LastResult, LearnerExercise } from '@/types';

const COLOURS: Record<SegmentState, string> = {
    correct: 'bg-success text-on-accent',
    partial: 'bg-warning text-on-accent',
    wrong: 'bg-danger text-on-accent',
    self_assessed: 'bg-accent-muted text-ink',
    pending:
        'border border-dashed border-accent-strong bg-surface text-accent-strong',
    unanswered: 'bg-divider text-ink-muted',
};

const ICONS: Record<SegmentState, typeof Check | null> = {
    correct: Check,
    partial: Minus,
    wrong: X,
    self_assessed: PenLine,
    pending: CircleDashed,
    unanswered: null,
};

/**
 * One button per exercise, coloured by its last try and with an icon, so
 * the state never rests on colour alone. Any segment opens its exercise;
 * the current one carries a ring and `aria-current`.
 */
export function ProgressSegments({
    exercises,
    results,
    current,
    onOpen,
}: {
    exercises: LearnerExercise[];
    results: Record<string, LastResult>;
    /** The open exercise's index, or null on the summary. */
    current: number | null;
    onOpen: (index: number) => void;
}) {
    const { t } = useTrans();

    return (
        <nav aria-label={t('practice.player.progress')}>
            <ol className="flex gap-1">
                {exercises.map((exercise, index) => {
                    const result = results[exercise.key];
                    const state = segmentState(result);
                    const Icon = ICONS[state];

                    return (
                        <li key={exercise.key} className="min-w-0 flex-1">
                            <button
                                type="button"
                                onClick={() => onOpen(index)}
                                aria-current={
                                    index === current ? 'step' : undefined
                                }
                                aria-label={t('practice.player.segment', {
                                    number: index + 1,
                                    state: t(
                                        `practice.player.state.${stateLine(result)}`,
                                        {
                                            score: result?.score ?? 0,
                                        },
                                    ),
                                })}
                                className="group flex h-11 w-full items-center"
                            >
                                <span
                                    data-state={state}
                                    className={cn(
                                        'flex h-4 w-full items-center justify-center rounded-pill transition-[height] group-hover:h-5',
                                        COLOURS[state],
                                        index === current &&
                                            'h-5 ring-2 ring-accent-strong ring-offset-2 ring-offset-surface',
                                    )}
                                >
                                    {Icon !== null && (
                                        <Icon
                                            aria-hidden="true"
                                            className="size-3"
                                        />
                                    )}
                                </span>
                            </button>
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
