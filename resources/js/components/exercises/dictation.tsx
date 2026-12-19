import { Check, Play, X } from 'lucide-react';
import { useId, useRef, useState } from 'react';
import type { AnswerProps } from '@/components/exercises/answer-types';
import { markClasses } from '@/components/exercises/item-mark';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';

/**
 * Listen and type. `max_plays` is counted in the browser: a learning aid,
 * not a control (the answer is still graded on the server). Once graded,
 * the reference is shown word by word, each heard or missed.
 */
export function DictationAnswer({
    exercise,
    value,
    onChange,
    result,
    labelledBy,
    audioUrl,
}: AnswerProps<'dictation'>) {
    const { t, choice } = useTrans();
    const inputId = useId();
    const audio = useRef<HTMLAudioElement>(null);
    const [plays, setPlays] = useState(0);
    const maxPlays = exercise.content.max_plays;
    const playsLeft = maxPlays === null ? null : Math.max(0, maxPlays - plays);

    const play = () => {
        if (audio.current === null || playsLeft === 0) {
            return;
        }

        setPlays((count) => count + 1);
        audio.current.currentTime = 0;
        void audio.current.play();
    };

    return (
        <div
            role="group"
            aria-labelledby={labelledBy}
            className="flex flex-col gap-4"
        >
            <div className="flex flex-wrap items-center gap-3">
                <Button
                    type="button"
                    variant="outline"
                    size="lg"
                    onClick={play}
                    disabled={playsLeft === 0 || audioUrl === null}
                >
                    <Play aria-hidden="true" />
                    {t('practice.answer.dictation.play')}
                </Button>
                {playsLeft !== null && (
                    <span
                        className="text-body-sm text-ink-muted"
                        aria-live="polite"
                    >
                        {playsLeft === 0
                            ? t('practice.answer.dictation.no_plays')
                            : choice(
                                  'practice.answer.dictation.plays_left',
                                  playsLeft,
                              )}
                    </span>
                )}
                {audioUrl !== null && (
                    <audio ref={audio} preload="none" src={audioUrl} />
                )}
            </div>
            <div className="flex flex-col gap-1.5">
                <label
                    htmlFor={inputId}
                    className="text-body-sm font-semibold text-ink"
                >
                    {t('practice.answer.dictation.input')}
                </label>
                <textarea
                    id={inputId}
                    rows={3}
                    autoComplete="off"
                    spellCheck={false}
                    value={value.text}
                    readOnly={result !== null}
                    onChange={(event) => onChange({ text: event.target.value })}
                    className={cn(
                        'min-h-24 w-full rounded-control border bg-surface px-3 py-2 text-body text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-strong',
                        markClasses(
                            result === null
                                ? null
                                : result.attempt.is_correct === true,
                        ),
                    )}
                />
            </div>
            {result !== null && result.items.length > 0 && (
                <div className="flex flex-col gap-2">
                    <p className="text-body-sm font-semibold text-ink">
                        {t('practice.answer.dictation.heard')}
                    </p>
                    <ol className="flex flex-wrap gap-1.5">
                        {result.items.map((item) => (
                            <li
                                key={item.id}
                                className={cn(
                                    'inline-flex items-center gap-1 rounded-control border px-2 py-1 text-body-sm text-ink',
                                    markClasses(item.correct),
                                )}
                            >
                                {item.correct ? (
                                    <Check
                                        aria-hidden="true"
                                        className="size-3.5 text-success-text"
                                    />
                                ) : (
                                    <X
                                        aria-hidden="true"
                                        className="size-3.5 text-danger"
                                    />
                                )}
                                <span>{item.expected}</span>
                                <span className="sr-only">
                                    {item.correct
                                        ? t('practice.feedback.right')
                                        : t('practice.feedback.wrong_item')}
                                </span>
                            </li>
                        ))}
                    </ol>
                </div>
            )}
        </div>
    );
}
