import { Link, router, usePage } from '@inertiajs/react';
import { Lock, RotateCcw } from 'lucide-react';
import { useEffect, useEffectEvent, useId, useRef, useState } from 'react';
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
import {
    isScored,
    rubricTotal,
    SelfAssessment,
} from '@/components/exercises/self-assessment';
import type { RubricPoints } from '@/components/exercises/self-assessment';
import { UnavailableExercise } from '@/components/exercises/unavailable-exercise';
import { Button } from '@/components/ui/button';
import { useExerciseAttempt } from '@/hooks/use-exercise-attempt';
import type { AttemptOutcome } from '@/hooks/use-exercise-attempt';
import { useTrans } from '@/hooks/use-trans';
import { audio as attemptAudio } from '@/routes/exercise-attempts';
import { index as practiceIndex } from '@/routes/practice';
import type {
    AttemptError,
    ExerciseType,
    GradedResult,
    LastResult,
    LearnerExercise,
    PracticePassage,
    PracticeShowProps,
    SelfAssessmentStep,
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
                    audioMaxKb={props.learnerAudioMaxKb}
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
    audioMaxKb,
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
    audioMaxKb: number;
    answerable: boolean;
    isLast: boolean;
    focusOnMount: boolean;
    onResult: (result: LastResult, announcement: string) => void;
    onLocked: () => void;
    onNext: () => void;
    onTryAgain: () => void;
}) {
    const { t } = useTrans();
    const { auth } = usePage().props;
    const { submit, selfAssess, resume, processing } = useExerciseAttempt();
    // Typed loosely here: each answer component narrows it to its own type.
    const definition = answerTypeOf(
        exercise,
    ) as unknown as AnswerDefinition<ExerciseType>;
    const [answer, setAnswer] = useState(() =>
        definition.empty(exercise.content as never),
    );
    const [graded, setGraded] = useState<GradedResult | null>(null);
    const [error, setError] = useState<AttemptError | null>(null);
    // A last attempt still waiting for its score opens on that step.
    const [pendingId] = useState(lastResult?.attemptId);
    const [step, setStep] = useState<SelfAssessmentStep | null>(null);
    const [points, setPoints] = useState<RubricPoints>({});
    const [scored, setScored] = useState<'saved' | 'elsewhere' | null>(null);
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
        // A resumed step arrives on its own: focus stays on the prompt.
        if (
            graded !== null ||
            scored !== null ||
            (step !== null && pendingId === undefined)
        ) {
            feedbackTitle.current?.focus();
        }
    }, [graded, scored, step, pendingId]);

    const complete =
        answerable &&
        definition.isComplete(exercise.content as never, answer as never);

    const fail = (failure: AttemptError) => {
        if (failure.kind === 'locked') {
            onLocked();
        } else if (failure.kind === 'conflict') {
            // Scored in another tab: there is nothing left to send.
            setScored('elsewhere');
            onResult(
                { status: 'self_assessed', score: null, isCorrect: null },
                t('practice.assessment.elsewhere'),
            );
        } else {
            setError(failure);
        }
    };

    const showPending = (outcome: AttemptOutcome<SelfAssessmentStep>) => {
        if (outcome.ok) {
            setError(null);
            setStep(outcome.value);
        } else {
            fail(outcome.error);
        }
    };

    const requestPending = useEffectEvent(resume);
    const onPending = useEffectEvent(showPending);

    useEffect(() => {
        if (pendingId !== undefined) {
            void requestPending(pendingId).then((outcome) =>
                onPending(outcome),
            );
        }
    }, [pendingId]);

    const saveScore = async () => {
        if (step === null || processing || !isScored(step.rubric, points)) {
            return;
        }

        setError(null);
        const outcome = await selfAssess(step.attempt.id, points);

        if (!outcome.ok) {
            fail(outcome.error);

            return;
        }

        setScored('saved');
        onResult(
            lastResultOf(outcome.value.attempt),
            t('practice.assessment.total', rubricTotal(step.rubric, points)),
        );
    };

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
            setStep(outcome.value);
            onResult(
                lastResultOf(outcome.value.attempt),
                t('practice.assessment.title'),
            );
        }
    };

    const Answer = definition.Component;
    const scoring = step !== null || pendingId !== undefined;
    const finished = graded !== null || scored !== null;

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
                    {!finished && step === null && lastResult !== undefined && (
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
            ) : scored === 'elsewhere' ? (
                <div className="flex flex-col gap-1 rounded-card bg-canvas p-4">
                    <h3
                        id={feedbackId}
                        ref={feedbackTitle}
                        tabIndex={-1}
                        className="font-display text-h3 font-bold text-ink focus:outline-none"
                    >
                        {t('practice.assessment.elsewhere')}
                    </h3>
                    <p className="text-body-sm text-ink-secondary">
                        {t('practice.assessment.note')}
                    </p>
                </div>
            ) : step !== null && 'task' in exercise.content ? (
                <SelfAssessment
                    task={exercise.content.task}
                    answer={writtenText(answer)}
                    recordingUrl={
                        exercise.type === 'speaking'
                            ? attemptAudio.url(step.attempt.id)
                            : null
                    }
                    step={step}
                    points={points}
                    onChange={(value) => {
                        setPoints(value);
                        setError(null);
                    }}
                    saved={scored === 'saved'}
                    locale={auth.user.theory_locale ?? 'en'}
                    titleRef={feedbackTitle}
                    titleId={feedbackId}
                />
            ) : scoring ? (
                error === null && (
                    <p role="status" className="text-body text-ink-secondary">
                        {t('practice.assessment.loading')}
                    </p>
                )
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
                    audioMaxKb={audioMaxKb}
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

            {error !== null && (
                <ErrorMessage
                    error={error}
                    networkText={t(
                        step !== null
                            ? 'practice.assessment.save_failed'
                            : pendingId !== undefined
                              ? 'practice.assessment.load_failed'
                              : 'practice.error.network',
                    )}
                    onRetry={
                        step !== null
                            ? saveScore
                            : pendingId !== undefined
                              ? () => {
                                    setError(null);
                                    void resume(pendingId).then(showPending);
                                }
                              : check
                    }
                    // Nothing else on screen can ask for the pending step again.
                    alwaysRetry={step === null && pendingId !== undefined}
                />
            )}

            <div className="sticky bottom-0 -mx-5 flex flex-wrap items-center justify-end gap-3 border-t border-border bg-surface px-5 pt-4 pb-4 sm:static sm:mx-0 sm:px-0 sm:pb-0">
                {!finished ? (
                    <>
                        <Button
                            type="button"
                            variant="ghost"
                            size="lg"
                            onClick={onNext}
                        >
                            {scoring
                                ? t('practice.assessment.later')
                                : t('practice.player.skip')}
                        </Button>
                        {step !== null && (
                            <Button
                                type="button"
                                size="lg"
                                disabled={
                                    processing || !isScored(step.rubric, points)
                                }
                                onClick={saveScore}
                            >
                                {t('practice.assessment.save')}
                            </Button>
                        )}
                        {answerable && !scoring && (
                            <Button
                                type="button"
                                size="lg"
                                disabled={!complete || processing}
                                onClick={check}
                            >
                                {exercise.type === 'speaking'
                                    ? t('practice.answer.speaking.send')
                                    : t('practice.player.check')}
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

/** The learner's own text, when this visit typed one. */
function writtenText(answer: unknown): string | null {
    const text = (answer as { text?: unknown } | undefined)?.text;

    return typeof text === 'string' && text.trim() !== '' ? text : null;
}

function lastTryNote(
    t: (key: string, replacements?: Record<string, string | number>) => string,
    result: LastResult,
): string {
    switch (segmentState(result)) {
        case 'pending':
            return t('practice.player.pending');
        case 'self_assessed':
            if (result.score === null) {
                return t('practice.player.self_assessed_elsewhere');
            }

            return t('practice.player.self_assessed', {
                score: result.score ?? 0,
            });
        default:
            return t('practice.player.last_try', { score: result.score ?? 0 });
    }
}

function ErrorMessage({
    error,
    networkText,
    onRetry,
    alwaysRetry,
}: {
    error: AttemptError;
    networkText: string;
    onRetry: () => void;
    alwaysRetry: boolean;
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
                return networkText;
        }
    })();

    return (
        <div
            role="alert"
            className="flex flex-wrap items-center justify-between gap-3 rounded-card border border-danger bg-canvas p-4"
        >
            <p className="text-body-sm text-ink">{text}</p>
            {(error.kind === 'network' ||
                (alwaysRetry && error.kind !== 'not_found')) && (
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
