import { useState } from 'react';
import type { AnswerProps } from '@/components/exercises/answer-types';
import { ItemMark, markClasses } from '@/components/exercises/item-mark';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';

const itemClasses =
    'flex min-h-11 w-full items-center gap-3 rounded-control border px-4 py-2 text-left text-body text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-strong disabled:cursor-default';

/** The number badge of a pair: text, so the pair never relies on colour alone. */
function PairNumber({ number }: { number: number }) {
    return (
        <span
            aria-hidden="true"
            className="inline-flex size-6 shrink-0 items-center justify-center rounded-pill bg-accent-strong text-caption font-bold text-on-accent"
        >
            {number}
        </span>
    );
}

/**
 * Tap-first matching: activate a left item (it becomes `aria-pressed`), then
 * a right item to pair them. Pairs share a number badge, and activating a
 * paired item unpairs it. Once graded, each left item shows its mark and, when
 * wrong, the partner it expected.
 */
export function MatchingAnswer({
    exercise,
    value,
    onChange,
    result,
    labelledBy,
}: AnswerProps<'matching'>) {
    const { t } = useTrans();
    const [active, setActive] = useState<string | null>(null);
    const { left, right } = exercise.content;
    const graded = result !== null;

    // Pair numbers follow the order the pairs were made in.
    const numberOfLeft = (id: string) =>
        value.pairs.findIndex(([pairLeft]) => pairLeft === id) + 1;
    const numberOfRight = (id: string) =>
        value.pairs.findIndex(([, pairRight]) => pairRight === id) + 1;

    const unpair = (index: number) =>
        onChange({ pairs: value.pairs.filter((_, at) => at !== index) });

    const pressLeft = (id: string) => {
        const number = numberOfLeft(id);

        if (number > 0) {
            unpair(number - 1);
            setActive(null);

            return;
        }

        setActive(active === id ? null : id);
    };

    const pressRight = (id: string) => {
        const number = numberOfRight(id);

        if (number > 0) {
            unpair(number - 1);

            return;
        }

        if (active === null) {
            return;
        }

        onChange({ pairs: [...value.pairs, [active, id]] });
        setActive(null);
    };

    const label = (text: string, number: number) =>
        number > 0
            ? t('practice.answer.matching.paired', { text, number })
            : text;

    return (
        <div
            role="group"
            aria-labelledby={labelledBy}
            className="flex flex-col gap-4"
        >
            <p className="text-body-sm text-ink-muted">
                {t('practice.answer.matching.hint')}
            </p>
            <div className="grid gap-6 sm:grid-cols-2">
                <div
                    role="group"
                    aria-label={t('practice.answer.matching.left')}
                    className="flex flex-col gap-2"
                >
                    {left.map((item) => {
                        const number = numberOfLeft(item.id);
                        const mark =
                            result?.items.find(
                                (candidate) => candidate.id === item.id,
                            ) ?? null;
                        const partner =
                            mark?.expected == null
                                ? null
                                : (right.find(
                                      (candidate) =>
                                          candidate.id === mark.expected,
                                  )?.text ?? mark.expected);

                        return (
                            <div key={item.id} className="flex flex-col gap-1">
                                <button
                                    type="button"
                                    aria-pressed={active === item.id}
                                    aria-label={label(item.text, number)}
                                    disabled={graded}
                                    onClick={() => pressLeft(item.id)}
                                    className={cn(
                                        itemClasses,
                                        mark !== null
                                            ? markClasses(mark.correct)
                                            : number > 0
                                              ? 'border-accent-strong bg-accent-soft'
                                              : active === item.id
                                                ? 'border-accent-strong bg-accent-tint'
                                                : 'border-field-border bg-surface',
                                    )}
                                >
                                    {number > 0 && (
                                        <PairNumber number={number} />
                                    )}
                                    <span className="min-w-0 flex-1">
                                        {item.text}
                                    </span>
                                </button>
                                {mark !== null && (
                                    <ItemMark
                                        correct={mark.correct}
                                        expected={partner}
                                    />
                                )}
                            </div>
                        );
                    })}
                </div>
                <div
                    role="group"
                    aria-label={t('practice.answer.matching.right')}
                    className="flex flex-col gap-2"
                >
                    {right.map((item) => {
                        const number = numberOfRight(item.id);

                        return (
                            <button
                                key={item.id}
                                type="button"
                                aria-label={label(item.text, number)}
                                disabled={graded}
                                onClick={() => pressRight(item.id)}
                                className={cn(
                                    itemClasses,
                                    number > 0
                                        ? 'border-accent-strong bg-accent-soft'
                                        : 'border-field-border bg-surface',
                                )}
                            >
                                {number > 0 && <PairNumber number={number} />}
                                <span className="min-w-0 flex-1">
                                    {item.text}
                                </span>
                            </button>
                        );
                    })}
                </div>
            </div>
        </div>
    );
}
