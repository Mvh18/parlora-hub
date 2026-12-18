import { useId } from 'react';
import type { AnswerProps } from '@/components/exercises/answer-types';
import { wordCount } from '@/components/exercises/answer-types';
import { ItemMark, markClasses } from '@/components/exercises/item-mark';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';

/**
 * Rewrite the original sentence with the keyword. The word counter is a
 * guide against `max_words`; it never blocks Check.
 */
export function TransformationAnswer({
    exercise,
    value,
    onChange,
    result,
    labelledBy,
}: AnswerProps<'transformation'>) {
    const { t } = useTrans();
    const inputId = useId();
    const counterId = useId();
    const { sentence, keyword, max_words } = exercise.content;
    const words = wordCount(value.text);
    const item = result?.items[0] ?? null;

    return (
        <div
            role="group"
            aria-labelledby={labelledBy}
            className="flex flex-col gap-4"
        >
            <figure className="flex flex-col gap-1">
                <figcaption className="text-caption font-semibold tracking-wide text-ink-muted uppercase">
                    {t('practice.answer.source')}
                </figcaption>
                <blockquote className="text-body-lg text-ink">
                    {sentence}
                </blockquote>
            </figure>
            <p className="flex flex-wrap items-center gap-2 text-body-sm text-ink-secondary">
                <span>{t('practice.answer.keyword')}</span>
                <span className="rounded-pill bg-accent-soft px-3 py-1 font-semibold text-ink uppercase">
                    {keyword}
                </span>
            </p>
            <div className="flex flex-col gap-1.5">
                <label
                    htmlFor={inputId}
                    className="text-body-sm font-semibold text-ink"
                >
                    {t('practice.answer.rewrite')}
                </label>
                <input
                    id={inputId}
                    type="text"
                    autoComplete="off"
                    spellCheck={false}
                    aria-describedby={counterId}
                    value={value.text}
                    readOnly={result !== null}
                    onChange={(event) => onChange({ text: event.target.value })}
                    className={cn(
                        'h-11 w-full rounded-control border bg-surface px-3 text-body text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-strong',
                        markClasses(item?.correct ?? null),
                    )}
                />
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <span
                        id={counterId}
                        className={cn(
                            'text-body-sm',
                            words > max_words
                                ? 'font-semibold text-warning-text'
                                : 'text-ink-muted',
                        )}
                    >
                        {t('practice.answer.words', {
                            count: words,
                            max: max_words,
                        })}
                    </span>
                    {item !== null && <ItemMark correct={item.correct} />}
                </div>
            </div>
        </div>
    );
}
