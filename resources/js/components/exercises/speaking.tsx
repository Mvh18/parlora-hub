import { CircleAlert, Mic, RotateCcw, Square } from 'lucide-react';
import { useEffect, useEffectEvent, useId, useRef, useState } from 'react';
import type { AnswerProps } from '@/components/exercises/answer-types';
import { Button } from '@/components/ui/button';
import { useRecorder } from '@/hooks/use-recorder';
import { useTrans } from '@/hooks/use-trans';

/** Seconds as m:ss. */
export function clock(seconds: number): string {
    return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
}

/**
 * Prepare, record, listen back. The countdown only gives time to think: at
 * zero it waits, because the microphone opens on the learner's click alone.
 * A recording over the size limit never becomes the answer, so it cannot
 * be sent.
 */
export function SpeakingAnswer({
    exercise,
    value,
    onChange,
    labelledBy,
    audioMaxKb,
}: AnswerProps<'speaking'>) {
    const { t } = useTrans();
    const { task, prep_seconds, max_seconds } = exercise.content;
    const { state, elapsed, recording, start, stop, cancel } =
        useRecorder(max_seconds);
    const [preparation, setPreparation] = useState(prep_seconds);
    const reviewId = useId();
    const startButton = useRef<HTMLButtonElement>(null);
    const stopButton = useRef<HTMLButtonElement>(null);
    const reviewTitle = useRef<HTMLHeadingElement>(null);
    const previousState = useRef(state);

    const preparing = state === 'idle' && preparation > 0;
    const tooLarge =
        recording !== null && recording.blob.size > audioMaxKb * 1024;
    const audio = tooLarge ? null : (recording?.blob ?? null);

    useEffect(() => {
        if (!preparing) {
            return;
        }

        const timer = setInterval(
            () => setPreparation((left) => Math.max(0, left - 1)),
            1000,
        );

        return () => clearInterval(timer);
    }, [preparing]);

    const report = useEffectEvent((next: Blob | null) => {
        if (next !== value.audio) {
            onChange({ audio: next });
        }
    });

    useEffect(() => report(audio), [audio]);

    // Each step replaces the button that led to it: focus follows.
    useEffect(() => {
        if (previousState.current === state) {
            return;
        }

        previousState.current = state;

        if (state === 'recording') {
            stopButton.current?.focus();
        } else if (state === 'recorded') {
            reviewTitle.current?.focus();
        } else if (state === 'idle' || state === 'failed') {
            startButton.current?.focus();
        }
    }, [state]);

    const record = () => {
        setPreparation(0);
        void start();
    };

    const limit = clock(max_seconds);
    const problem =
        state === 'denied' || state === 'failed' || state === 'unsupported'
            ? state
            : null;

    return (
        <div
            role="group"
            aria-labelledby={labelledBy}
            className="flex flex-col gap-4"
        >
            <p className="text-body-lg whitespace-pre-line text-ink">{task}</p>

            {problem !== null && (
                <Problem
                    title={t(`practice.answer.speaking.${problem}.title`)}
                    body={t(`practice.answer.speaking.${problem}.body`)}
                />
            )}

            {state === 'recorded' && recording !== null ? (
                <section
                    aria-labelledby={reviewId}
                    className="flex flex-col gap-3 rounded-card bg-canvas p-4"
                >
                    <h3
                        id={reviewId}
                        ref={reviewTitle}
                        tabIndex={-1}
                        className="text-body font-semibold text-ink focus:outline-none"
                    >
                        {t('practice.answer.speaking.review', {
                            time: clock(elapsed),
                        })}
                    </h3>
                    <audio
                        controls
                        src={recording.url}
                        aria-label={t('practice.answer.speaking.player')}
                        className="w-full"
                    />
                    {tooLarge ? (
                        <Problem
                            title={t(
                                'practice.answer.speaking.too_large.title',
                            )}
                            body={t('practice.answer.speaking.too_large.body')}
                        />
                    ) : (
                        <p className="text-body-sm text-ink-secondary">
                            {t('practice.answer.speaking.review_hint')}
                        </p>
                    )}
                    <Button
                        type="button"
                        variant="outline"
                        className="self-start"
                        onClick={record}
                    >
                        <RotateCcw aria-hidden="true" />
                        {t('practice.answer.speaking.again')}
                    </Button>
                </section>
            ) : (
                state !== 'unsupported' && (
                    <div className="flex flex-col items-center gap-4 bubble-bl bg-inverse px-4 py-7 text-center text-on-inverse">
                        <p
                            role="status"
                            className="flex items-center gap-2 text-body-sm text-on-inverse-muted"
                        >
                            {state === 'recording' && (
                                <span
                                    aria-hidden="true"
                                    className="size-2.5 rounded-full bg-danger motion-safe:animate-pulse"
                                />
                            )}
                            {state === 'recording'
                                ? t('practice.answer.speaking.recording')
                                : state === 'requesting'
                                  ? t('practice.answer.speaking.requesting')
                                  : preparing
                                    ? t('practice.answer.speaking.preparing')
                                    : t('practice.answer.speaking.ready')}
                        </p>

                        {state === 'recording' ? (
                            <>
                                <p
                                    role="timer"
                                    className="font-display text-h1 font-bold"
                                >
                                    {t('practice.answer.speaking.elapsed', {
                                        elapsed: clock(elapsed),
                                        max: limit,
                                    })}
                                </p>
                                <div className="flex flex-wrap justify-center gap-3">
                                    <Button
                                        ref={stopButton}
                                        type="button"
                                        size="lg"
                                        className={ON_INVERSE}
                                        onClick={stop}
                                    >
                                        <Square aria-hidden="true" />
                                        {t('practice.answer.speaking.stop')}
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="lg"
                                        className="focus-visible:ring-on-inverse"
                                        onClick={cancel}
                                    >
                                        {t('practice.answer.speaking.cancel')}
                                    </Button>
                                </div>
                                <p className="text-body-sm text-on-inverse-muted">
                                    {t('practice.answer.speaking.auto_stop', {
                                        max: limit,
                                    })}
                                </p>
                            </>
                        ) : (
                            <>
                                {preparing && (
                                    <p
                                        role="timer"
                                        className="font-display text-h1 font-bold"
                                    >
                                        {clock(preparation)}
                                    </p>
                                )}
                                <Button
                                    ref={startButton}
                                    type="button"
                                    size="lg"
                                    className={ON_INVERSE}
                                    onClick={record}
                                >
                                    <Mic aria-hidden="true" />
                                    {preparing
                                        ? t(
                                              'practice.answer.speaking.start_now',
                                          )
                                        : t('practice.answer.speaking.start')}
                                </Button>
                                <p className="text-body-sm text-on-inverse-muted">
                                    {t('practice.answer.speaking.limit', {
                                        max: limit,
                                    })}
                                </p>
                            </>
                        )}
                    </div>
                )
            )}
        </div>
    );
}

const ON_INVERSE =
    'bg-on-inverse text-inverse hover:bg-on-inverse/90 focus-visible:ring-accent-on-inverse';

function Problem({ title, body }: { title: string; body: string }) {
    return (
        <div
            role="alert"
            className="flex items-start gap-3 rounded-card border border-danger bg-canvas p-4"
        >
            <CircleAlert
                aria-hidden="true"
                className="mt-0.5 size-5 shrink-0 text-danger"
            />
            <div className="flex flex-col gap-1">
                <p className="font-semibold text-ink">{title}</p>
                <p className="text-body-sm text-ink-secondary">{body}</p>
            </div>
        </div>
    );
}
