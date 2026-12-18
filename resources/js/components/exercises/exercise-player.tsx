import { Link, router } from '@inertiajs/react';
import { Lock, RotateCcw } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import { answerTypeOf } from '@/components/exercises/answer-types';
import type { AnswerDefinition } from '@/components/exercises/answer-types';
import {
    FeedbackPanel,
    feedbackTone,
} from '@/components/exercises/feedback-panel';
import { LessonSummary } from '@/components/exercises/lesson-summary';
import { PassagePanel } from '@/components/exercises/passage-panel';
import { ProgressSegments } from '@/components/exercises/progress-segments';
import {
    isAnswerable,
    lastResultOf,
    segmentState,
} from '@/components/exercises/results';
import { UnavailableExercise } from '@/components/exercises/unavailable-exercise';
import { Button } from '@/components/ui/button';
import { useExerciseAttempt } from '@/hooks/use-exercise-attempt';
import { useTrans } from '@/hooks/use-trans';
import { index as practiceIndex } from '@/routes/practice';
import type {
    AttemptError,
    ExerciseType,
    GradedResult,
    LastResult,
    LearnerExercise,
    PracticePassage,
    PracticeShowProps,
} from '@/types';

/** The first exercise without a result, or null (the summary) when all have one. */
export function firstOpen(
    exercises: LearnerExercise[],
    results: Record<string, LastResult>,
): number | null {
    const index = exercises.findIndex((exercise) => !(exercise.key in results));

    return index === -1 ? null : index;
}

/**
 * A lesson's exercises one at a time: segmented progress, check → feedback
 * → continue, and the summary at the end. Results update in place as the
 * learner answers; only the current exercise is mounted.
 */
export function ExercisePlayer(props: PracticeShowProps) {
    const { lesson, exercises, passages, audio } = props;
    const [results, setResults] = useState(props.results);
    const [current, setCurrent] = useState(() =>
        firstOpen(exercises, props.results),
    );
    // Bumped on every open, so reopening the same exercise starts fresh.
    const [round, setRound] = useState(0);
    const [locked, setLocked] = useState(false);
    const [announcement, setAnnouncement] = useState('');
    const [focusOnOpen, setFocusOnOpen] = useState(false);
    const answeredThisVisit = useRef(false);
    const summaryTitle = useRef<HTMLHeadingElement>(null);

    const open = (index: number | null) => {
        setCurrent(index);
        setRound((value) => value + 1);
        setAnnouncement('');
        setFocusOnOpen(true);

        // The level figure in the props predates this visit's answers.
        if (index === null && answeredThisVisit.current) {
            answeredThisVisit.current = false;
            router.reload({ only: ['levelAccuracy'] });
        }
    };

    useEffect(() => {
        if (current === null && focusOnOpen) {
            summaryTitle.current?.focus();
        }
    }, [current, focusOnOpen, round]);

    const next = () =>
        open(
            current === null || current + 1 >= exercises.length
                ? null
                : current + 1,
        );

    if (locked) {
        return <LockedState />;
    }

    const exercise = current === null ? null : exercises[current];

    return (
        <div className="flex flex-col gap-5">
            <ProgressSegments
                exercises={exercises}
                results={results}
                current={current}
                onOpen={open}
            />
            <div aria-live="polite" className="sr-only">
                {announcement}
            </div>
            {exercise === null ? (
                <LessonSummary
                    lesson={lesson}
                    exercises={exercises}
                    results={results}
                    audio={audio}
                    levelAccuracy={props.levelAccuracy}
                    onTryAgain={open}
                    titleRef={summaryTitle}
                />
            ) : (
                <ExerciseCard
                    key={`${exercise.key}:${round}`}
                    exercise={exercise}
                    number={(current ?? 0) + 1}
                    total={exercises.length}
                    lastResult={results[exercise.key]}
                    passage={
                        exercise.passage === null
                            ? null
                            : (passages[exercise.passage] ?? null)
                    }
                    audioUrl={audio[exercise.key] ?? null}
                    answerable={isAnswerable(exercise, audio)}
                    isLast={(current ?? 0) + 1 >= exercises.length}
                    focusOnMount={focusOnOpen}
                    onResult={(result, text) => {
                        answeredThisVisit.current = true;
                        setResults((previous) => ({
                            ...previous,
                            [exercise.key]: result,
                        }));
                        setAnnouncement(text);
                    }}
                    onLocked={() => setLocked(true)}
                    onNext={next}
                    onTryAgain={() => open(current)}
                />
            )}
        </div>
    );
}

function ExerciseCard({
    exercise,
    number,
    total,
    lastResult,
    passage,
    audioUrl,
    answerable,
    isLast,
    focusOnMount,
    onResult,
    onLocked,
    onNext,
    onTryAgain,
}: {
    exercise: LearnerExercise;
    number: number;
    total: number;
    lastResult: LastResult | undefined;
    passage: PracticePassage | null;
    audioUrl: string | null;
    answerable: boolean;
    isLast: boolean;
    focusOnMount: boolean;
    onResult: (result: LastResult, announcement: string) => void;
    onLocked: () => void;
    onNext: () => void;
    onTryAgain: () => void;
}) {
    const { t } = useTrans();
    const { submit, processing } = useExerciseAttempt();
    // Typed loosely here: each answer component narrows it to its own type.
    const definition = answerTypeOf(exercise) as
        | AnswerDefinition<ExerciseType>
        | undefined;
    const [answer, setAnswer] = useState(() =>
        definition?.empty(exercise.content as never),
    );
    const [graded, setGraded] = useState<GradedResult | null>(null);
    const [error, setError] = useState<AttemptError | null>(null);
    const promptId = useId();
    const feedbackId = useId();
    const prompt = useRef<HTMLHeadingElement>(null);
    const feedbackTitle = useRef<HTMLHeadingElement>(null);

    useEffect(() => {
        if (focusOnMount) {
            prompt.current?.focus();
        }
    }, [focusOnMount]);

    useEffect(() => {
        if (graded !== null) {
            feedbackTitle.current?.focus();
        }
    }, [graded]);

    const canAnswer =
        answerable && definition !== undefined && answer !== undefined;
    const complete =
        canAnswer &&
        definition.isComplete(exercise.content as never, answer as never);

    const check = async () => {
        if (!complete || processing) {
            return;
        }

        setError(null);
        const outcome = await submit(exercise, { ...(answer as object) });

        if (!outcome.ok) {
            if (outcome.error.kind === 'locked') {
                onLocked();
            } else {
                setError(outcome.error);
            }

            return;
        }

        if (outcome.value.kind === 'graded') {
            const tone = feedbackTone(outcome.value.attempt.score);
            setGraded(outcome.value);
            onResult(
                lastResultOf(outcome.value.attempt),
                t(`practice.feedback.${tone}`),
            );
        } else {
            onResult(lastResultOf(outcome.value.attempt), '');
        }
    };

    const Answer = definition?.Component;

    return (
        <section
            aria-labelledby={promptId}
            className="flex flex-col gap-5 rounded-card border border-border bg-surface p-5 sm:p-7"
        >
            <div className="flex flex-col gap-1.5">
                <p className="flex flex-wrap items-center gap-x-3 text-body-sm text-ink-muted">
                    <span>
                        {t('practice.player.counter', { number, total })}
                    </span>
                    {graded === null && lastResult !== undefined && (
                        <span className="font-semibold text-ink-secondary">
                            {lastTryNote(t, lastResult)}
                        </span>
                    )}
                </p>
                <h2
                    id={promptId}
                    ref={prompt}
                    tabIndex={-1}
                    className="font-display text-h2 font-bold text-ink focus:outline-none"
                >
                    {exercise.prompt}
                </h2>
            </div>

            {passage !== null && <PassagePanel passage={passage} />}

            {!answerable ? (
                <UnavailableExercise
                    title={t('practice.answer.dictation.no_audio')}
                    body={t('practice.answer.dictation.no_audio_body')}
                />
            ) : Answer === undefined || answer === undefined ? (
                <UnavailableExercise />
            ) : (
                <Answer
                    exercise={exercise as never}
                    value={answer}
                    onChange={(value) => {
                        setAnswer(value);
                        setError(null);
                    }}
                    result={graded}
                    labelledBy={promptId}
                    audioUrl={audioUrl}
                />
            )}

            {graded !== null && (
                <FeedbackPanel
                    exercise={exercise}
                    result={graded}
                    titleRef={feedbackTitle}
                    titleId={feedbackId}
                />
            )}

            {error !== null && <ErrorMessage error={error} onRetry={check} />}

            <div className="sticky bottom-0 -mx-5 flex flex-wrap items-center justify-end gap-3 border-t border-border bg-surface px-5 pt-4 pb-4 sm:static sm:mx-0 sm:px-0 sm:pb-0">
                {graded === null ? (
                    <>
                        <Button
                            type="button"
                            variant="ghost"
                            size="lg"
                            onClick={onNext}
                        >
                            {t('practice.player.skip')}
                        </Button>
                        {canAnswer && (
                            <Button
                                type="button"
                                size="lg"
                                disabled={!complete || processing}
                                onClick={check}
                            >
                                {t('practice.player.check')}
                            </Button>
                        )}
                    </>
                ) : (
                    <>
                        <Button
                            type="button"
                            variant="outline"
                            size="lg"
                            onClick={onTryAgain}
                        >
                            <RotateCcw aria-hidden="true" />
                            {t('practice.player.try_again')}
                        </Button>
                        <Button type="button" size="lg" onClick={onNext}>
                            {isLast
                                ? t('practice.player.summary')
                                : t('practice.player.continue')}
                        </Button>
                    </>
                )}
            </div>
        </section>
    );
}

function lastTryNote(
    t: (key: string, replacements?: Record<string, string | number>) => string,
    result: LastResult,
): string {
    switch (segmentState(result)) {
        case 'pending':
            return t('practice.player.pending');
        case 'self_assessed':
            return t('practice.player.self_assessed', {
                score: result.score ?? 0,
            });
        default:
            return t('practice.player.last_try', { score: result.score ?? 0 });
    }
}

function ErrorMessage({
    error,
    onRetry,
}: {
    error: AttemptError;
    onRetry: () => void;
}) {
    const { t } = useTrans();

    const text = (() => {
        switch (error.kind) {
            case 'rate_limited':
                return error.retryAfter === null
                    ? t('practice.error.rate_limited_now')
                    : t('practice.error.rate_limited', {
                          seconds: error.retryAfter,
                      });
            case 'invalid': {
                const messages = Object.values(error.errors);

                return messages.length > 0
                    ? messages.join(' ')
                    : t('practice.error.invalid');
            }
            case 'conflict':
                return t('practice.error.conflict');
            case 'not_found':
                return t('practice.error.not_found');
            default:
                return t('practice.error.network');
        }
    })();

    return (
        <div
            role="alert"
            className="flex flex-wrap items-center justify-between gap-3 rounded-card border border-danger bg-canvas p-4"
        >
            <p className="text-body-sm text-ink">{text}</p>
            {error.kind === 'network' && (
                <Button type="button" variant="outline" onClick={onRetry}>
                    {t('practice.error.retry')}
                </Button>
            )}
        </div>
    );
}

function LockedState() {
    const { t } = useTrans();

    return (
        <section
            aria-labelledby="practice-locked-title"
            className="flex max-w-xl flex-col gap-3 bubble-bl border border-border bg-surface p-7"
        >
            <Lock aria-hidden="true" className="size-6 text-ink-muted" />
            <h2
                id="practice-locked-title"
                className="font-display text-h2 font-bold text-ink"
            >
                {t('practice.error.locked.title')}
            </h2>
            <p className="text-body text-ink-secondary">
                {t('practice.error.locked.body')}
            </p>
            <Button asChild size="lg" className="self-start">
                <Link href={practiceIndex()}>
                    {t('practice.error.locked.link')}
                </Link>
            </Button>
        </section>
    );
}
