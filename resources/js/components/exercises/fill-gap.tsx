import { Fragment } from 'react';
import type { AnswerProps } from '@/components/exercises/answer-types';
import { ItemMark, markClasses } from '@/components/exercises/item-mark';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';

/** `{{gap-id}}` markers, as App\Data\Exercises\ExerciseIds::GAP_MARKER. */
const GAP_MARKER = /\{\{\s*([A-Za-z0-9][A-Za-z0-9_-]*)\s*\}\}/g;

type Part = { kind: 'text'; text: string } | { kind: 'gap'; id: string };

/** The text split into plain runs and gaps, in order. */
export function parts(text: string): Part[] {
    const result: Part[] = [];
    let last = 0;

    for (const match of text.matchAll(GAP_MARKER)) {
        if (match.index > last) {
            result.push({ kind: 'text', text: text.slice(last, match.index) });
        }

        result.push({ kind: 'gap', id: match[1] });
        last = match.index + match[0].length;
    }

    if (last < text.length) {
        result.push({ kind: 'text', text: text.slice(last) });
    }

    return result;
}

/** The gap ids in order of appearance, without repeats. */
export function gapIds(text: string): string[] {
    return [
        ...new Set(
            parts(text).flatMap((part) =>
                part.kind === 'gap' ? [part.id] : [],
            ),
        ),
    ];
}

/**
 * The sentence with one labelled input per gap. Once graded, each gap shows
 * its mark and, when wrong, the expected word beside it.
 */
export function FillGapAnswer({
    exercise,
    value,
    onChange,
    result,
    labelledBy,
}: AnswerProps<'fill_gap'>) {
    const { t } = useTrans();
    const ids = gapIds(exercise.content.text);

    return (
        <div
            role="group"
            aria-labelledby={labelledBy}
            className="text-body-lg leading-loose text-ink"
        >
            {parts(exercise.content.text).map((part, index) => {
                if (part.kind === 'text') {
                    return <Fragment key={index}>{part.text}</Fragment>;
                }

                const item =
                    result?.items.find(
                        (candidate) => candidate.id === part.id,
                    ) ?? null;
                const number = ids.indexOf(part.id) + 1;

                return (
                    <span
                        key={index}
                        className="mx-1 inline-flex flex-wrap items-center gap-1.5 align-baseline"
                    >
                        <input
                            type="text"
                            autoComplete="off"
                            autoCapitalize="off"
                            spellCheck={false}
                            aria-label={t('practice.answer.gap', {
                                number,
                                total: ids.length,
                            })}
                            value={value.answers[part.id] ?? ''}
                            readOnly={result !== null}
                            onChange={(event) =>
                                onChange({
                                    answers: {
                                        ...value.answers,
                                        [part.id]: event.target.value,
                                    },
                                })
                            }
                            className={cn(
                                'h-11 w-36 rounded-control border bg-surface px-3 text-body text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-strong',
                                markClasses(item?.correct ?? null),
                                item !== null &&
                                    !item.correct &&
                                    'line-through',
                            )}
                        />
                        {item !== null && (
                            <ItemMark
                                correct={item.correct}
                                expected={item.expected}
                            />
                        )}
                    </span>
                );
            })}
        </div>
    );
}
