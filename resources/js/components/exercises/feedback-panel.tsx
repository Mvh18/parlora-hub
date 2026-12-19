import { CircleAlert, CircleCheck, CircleX } from 'lucide-react';
import type { Ref } from 'react';
import { parts } from '@/components/exercises/fill-gap';
import { Markdown } from '@/components/markdown';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import type { ExerciseItem, GradedResult, LearnerExercise } from '@/types';

export type FeedbackTone = 'correct' | 'partial' | 'wrong';

export function feedbackTone(score: number | null): FeedbackTone {
    if (score === 100) {
        return 'correct';
    }

    return (score ?? 0) > 0 ? 'partial' : 'wrong';
}

/**
 * The verdict on a graded answer, in the speech-bubble shape: a title, the
 * score when the type has several items, the expected answer when the
 * learner's differs and the explanation. The title takes focus.
 */
export function FeedbackPanel({
    exercise,
    result,
    titleRef,
    titleId,
}: {
    exercise: LearnerExercise;
    result: GradedResult;
    titleRef: Ref<HTMLHeadingElement>;
    titleId: string;
}) {
    const { t } = useTrans();
    const tone = feedbackTone(result.attempt.score);
    const right = result.items.filter((item) => item.correct).length;
    const expected =
        tone === 'correct' ? null : expectedAnswer(exercise, result.expected);
    const Icon = { correct: CircleCheck, partial: CircleAlert, wrong: CircleX }[
        tone
    ];

    return (
        <section
            aria-labelledby={titleId}
            data-tone={tone}
            className={cn(
                'bubble-md flex flex-col gap-3 border p-5',
                tone === 'correct' && 'border-success bg-success-soft',
                tone === 'partial' && 'border-warning bg-warning-soft',
                tone === 'wrong' && 'border-danger bg-canvas',
            )}
        >
            <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                <Icon
                    aria-hidden="true"
                    className={cn(
                        'size-6 shrink-0',
                        tone === 'correct' && 'text-success-text',
                        tone === 'partial' && 'text-warning-text',
                        tone === 'wrong' && 'text-danger',
                    )}
                />
                <h3
                    id={titleId}
                    ref={titleRef}
                    tabIndex={-1}
                    className="font-display text-h3 font-bold text-ink focus:outline-none"
                >
                    {t(`practice.feedback.${tone}`)}
                </h3>
                {result.items.length > 1 && (
                    <span className="text-body-sm font-semibold text-ink-secondary">
                        {t('practice.feedback.score', {
                            right,
                            total: result.items.length,
                            percentage: result.attempt.score ?? 0,
                        })}
                    </span>
                )}
            </div>
            {expected !== null && expected.length > 0 && (
                <div className="flex flex-col gap-1">
                    <p className="text-body-sm font-semibold text-ink-secondary">
                        {t('practice.feedback.expected')}
                    </p>
                    <ul className="flex flex-col gap-0.5 text-body text-ink">
                        {expected.map((line, index) => (
                            <li key={index}>{line}</li>
                        ))}
                    </ul>
                </div>
            )}
            {result.explanation !== null && (
                <div className="flex flex-col gap-1">
                    <p className="text-body-sm font-semibold text-ink-secondary">
                        {t('practice.feedback.explanation')}
                    </p>
                    <Markdown className="text-body text-ink">
                        {result.explanation}
                    </Markdown>
                </div>
            )}
        </section>
    );
}

const textOf = (items: ExerciseItem[], id: unknown) =>
    items.find((item) => item.id === id)?.text ?? String(id);

/** The canonical answer as lines a learner can read, by type. */
export function expectedAnswer(
    exercise: LearnerExercise,
    expected: Record<string, unknown>,
): string[] {
    switch (exercise.type) {
        case 'multiple_choice': {
            const ids = (expected.selected as unknown[] | undefined) ?? [];

            return ids.map((id) => textOf(exercise.content.options, id));
        }
        case 'fill_gap': {
            const answers =
                (expected.answers as Record<string, string> | undefined) ?? {};

            return [
                parts(exercise.content.text)
                    .map((part) =>
                        part.kind === 'text'
                            ? part.text
                            : (answers[part.id] ?? ''),
                    )
                    .join(''),
            ];
        }
        case 'reorder': {
            const order = (expected.order as unknown[] | undefined) ?? [];

            return [
                order
                    .map((id) => textOf(exercise.content.tokens, id))
                    .join(' '),
            ];
        }
        case 'matching': {
            const pairs =
                (expected.pairs as [unknown, unknown][] | undefined) ?? [];

            return pairs.map(
                ([left, right]) =>
                    `${textOf(exercise.content.left, left)} → ${textOf(exercise.content.right, right)}`,
            );
        }
        default:
            return typeof expected.text === 'string' ? [expected.text] : [];
    }
}
