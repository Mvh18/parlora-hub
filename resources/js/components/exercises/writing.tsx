import { useId } from 'react';
import type { AnswerProps } from '@/components/exercises/answer-types';
import { wordCount } from '@/components/exercises/answer-types';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';

/**
 * A free text for the task. The word counter says when the text is outside
 * `min_words..max_words`, in words and not only in colour; it never blocks
 * Check.
 */
export function WritingAnswer({
    exercise,
    value,
    onChange,
    labelledBy,
}: AnswerProps<'writing'>) {
    const { t } = useTrans();
    const inputId = useId();
    const counterId = useId();
    const { task, min_words, max_words } = exercise.content;
    const words = wordCount(value.text);
    const outside =
        words < min_words ? 'short' : words > max_words ? 'long' : null;

    return (
        <div
            role="group"
            aria-labelledby={labelledBy}
            className="flex flex-col gap-4"
        >
            <p className="text-body-lg whitespace-pre-line text-ink">{task}</p>
            <div className="flex flex-col gap-1.5">
                <label
                    htmlFor={inputId}
                    className="text-body-sm font-semibold text-ink"
                >
                    {t('practice.answer.writing.input')}
                </label>
                <textarea
                    id={inputId}
                    rows={8}
                    aria-describedby={counterId}
                    value={value.text}
                    onChange={(event) => onChange({ text: event.target.value })}
                    className="min-h-40 w-full rounded-control border border-field-border bg-surface px-3 py-2 text-body text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-strong"
                />
                <p
                    id={counterId}
                    data-range={outside ?? 'inside'}
                    className={cn(
                        'text-body-sm',
                        words > 0 && outside !== null
                            ? 'font-semibold text-warning-text'
                            : 'text-ink-muted',
                    )}
                >
                    {t(`practice.answer.writing.${outside ?? 'inside'}`, {
                        count: words,
                        min: min_words,
                        max: max_words,
                    })}
                </p>
            </div>
        </div>
    );
}
