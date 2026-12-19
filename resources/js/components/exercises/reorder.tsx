import { useState } from 'react';
import type { AnswerProps } from '@/components/exercises/answer-types';
import { ItemMark, markClasses } from '@/components/exercises/item-mark';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import type { ExerciseItem } from '@/types';

const tokenClasses =
    'inline-flex min-h-11 min-w-11 items-center justify-center rounded-control border px-4 py-2 text-body text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-strong disabled:cursor-default';

/**
 * Tap-first word order: the tokens are buttons. Activating one appends it to
 * the answer line; activating a placed one returns it to the bank. The answer
 * line's DOM order is the answer, and every change is announced.
 */
export function ReorderAnswer({
    exercise,
    value,
    onChange,
    result,
    labelledBy,
}: AnswerProps<'reorder'>) {
    const { t } = useTrans();
    const [announcement, setAnnouncement] = useState('');
    const { tokens } = exercise.content;
    const graded = result !== null;
    const textOf = (id: string) =>
        tokens.find((token) => token.id === id)?.text ?? id;
    const placed = value.order
        .map((id) => tokens.find((token) => token.id === id))
        .filter((token): token is ExerciseItem => token !== undefined);
    const bank = tokens.filter((token) => !value.order.includes(token.id));
    const mark = result?.items.find((item) => item.id === 'order') ?? null;

    const announce = (
        key: 'placed' | 'returned',
        word: string,
        order: string[],
    ) =>
        setAnnouncement(
            t(`practice.answer.reorder.${key}`, { word }) +
                ' ' +
                (order.length === 0
                    ? t('practice.answer.reorder.empty_line')
                    : t('practice.answer.reorder.line', {
                          answer: order.map(textOf).join(' '),
                      })),
        );

    const place = (token: ExerciseItem) => {
        const order = [...value.order, token.id];
        onChange({ order });
        announce('placed', token.text, order);
    };

    const giveBack = (token: ExerciseItem) => {
        const order = value.order.filter((id) => id !== token.id);
        onChange({ order });
        announce('returned', token.text, order);
    };

    return (
        <div
            className="flex flex-col gap-4"
            role="group"
            aria-labelledby={labelledBy}
        >
            <p className="text-body-sm text-ink-muted">
                {t('practice.answer.reorder.hint')}
            </p>

            <div
                className={cn(
                    'flex min-h-16 flex-col gap-2 rounded-control border p-3',
                    mark === null
                        ? 'border-dashed border-field-border bg-surface'
                        : markClasses(mark.correct),
                )}
            >
                <ol
                    role="list"
                    aria-label={t('practice.answer.reorder.answer')}
                    className="flex flex-wrap items-center gap-2"
                >
                    {placed.map((token) => (
                        <li key={token.id}>
                            <button
                                type="button"
                                disabled={graded}
                                aria-label={t(
                                    'practice.answer.reorder.return',
                                    {
                                        word: token.text,
                                    },
                                )}
                                onClick={() => giveBack(token)}
                                className={cn(
                                    tokenClasses,
                                    'border-accent-strong bg-accent-soft',
                                )}
                            >
                                {token.text}
                            </button>
                        </li>
                    ))}
                </ol>
                {placed.length === 0 && (
                    <p className="text-body-sm text-ink-muted">
                        {t('practice.answer.reorder.placeholder')}
                    </p>
                )}
                {mark !== null && <ItemMark correct={mark.correct} />}
            </div>

            <div
                role="group"
                aria-label={t('practice.answer.reorder.bank')}
                className="flex flex-wrap gap-2"
            >
                {bank.map((token) => (
                    <button
                        key={token.id}
                        type="button"
                        disabled={graded}
                        onClick={() => place(token)}
                        className={cn(
                            tokenClasses,
                            'border-field-border bg-surface',
                        )}
                    >
                        {token.text}
                    </button>
                ))}
            </div>

            <div role="status" aria-live="polite" className="sr-only">
                {announcement}
            </div>
        </div>
    );
}
