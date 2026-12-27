import { Link, router } from '@inertiajs/react';
import { CircleCheck, RotateCcw } from 'lucide-react';
import { useState } from 'react';
import type { Ref } from 'react';
import {
    lessonFigures,
    segmentState,
    stateLine,
} from '@/components/exercises/results';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import { complete, show } from '@/routes/lessons';
import type { PracticeShowProps } from '@/types';

/** The level exam asks for this practice accuracy (Phase 4's 80 % rule). */
export const EXAM_THRESHOLD = 80;

/**
 * After the last exercise: the lesson's accuracy and answered count, the
 * level's practice accuracy against the exam threshold, a row per exercise
 * with Try again, and the offer to complete the lesson. Completing stays the
 * learner's decision: answering never completes a lesson.
 */
export function LessonSummary({
    lesson,
    exercises,
    results,
    audio,
    levelAccuracy,
    onTryAgain,
    titleRef,
}: Pick<
    PracticeShowProps,
    'lesson' | 'exercises' | 'results' | 'audio' | 'levelAccuracy'
> & {
    onTryAgain: (index: number) => void;
    titleRef: Ref<HTMLHeadingElement>;
}) {
    const { t } = useTrans();
    const [busy, setBusy] = useState(false);
    const figures = lessonFigures(exercises, results, audio);
    const level = levelAccuracy.percentage;

    const markComplete = () =>
        router.post(
            complete.url(lesson.key),
            {},
            {
                only: ['lesson'],
                preserveScroll: true,
                preserveState: true,
                onStart: () => setBusy(true),
                onFinish: () => setBusy(false),
            },
        );

    return (
        <section
            aria-labelledby="practice-summary-title"
            className="flex flex-col gap-6 rounded-card border border-border bg-surface p-5 sm:p-7"
        >
            <h2
                id="practice-summary-title"
                ref={titleRef}
                tabIndex={-1}
                className="font-display text-h2 font-bold text-ink focus:outline-none"
            >
                {t('practice.summary.title')}
            </h2>

            <dl className="grid gap-4 sm:grid-cols-2">
                <div className="flex flex-col gap-1 rounded-card bg-canvas p-4">
                    <dt className="text-body-sm text-ink-muted">
                        {t('practice.summary.accuracy')}
                    </dt>
                    <dd className="font-display text-display font-bold text-ink">
                        {figures.percentage === null
                            ? t('practice.summary.no_accuracy')
                            : t('practice.summary.percentage', {
                                  percentage: figures.percentage,
                              })}
                    </dd>
                    <dd className="text-body-sm text-ink-secondary">
                        {t('practice.summary.answered', {
                            answered: figures.answered,
                            total: figures.total,
                        })}
                    </dd>
                </div>
                <div className="flex flex-col gap-1 rounded-card bg-canvas p-4">
                    <dt className="text-body-sm text-ink-muted">
                        {t('practice.summary.level', {
                            code: lesson.level.code,
                        })}
                    </dt>
                    <dd className="font-display text-display font-bold text-ink">
                        {t('practice.summary.percentage', {
                            percentage: level ?? 0,
                        })}
                    </dd>
                    <dd
                        className={cn(
                            'text-body-sm',
                            (level ?? 0) >= EXAM_THRESHOLD
                                ? 'font-semibold text-success-text'
                                : 'text-ink-secondary',
                        )}
                    >
                        {(level ?? 0) >= EXAM_THRESHOLD
                            ? t('practice.summary.ready', {
                                  threshold: EXAM_THRESHOLD,
                              })
                            : t('practice.summary.threshold', {
                                  code: lesson.level.code,
                                  threshold: EXAM_THRESHOLD,
                              })}
                    </dd>
                </div>
            </dl>

            <div className="flex flex-col gap-2">
                <h3 className="font-display text-h3 font-bold text-ink">
                    {t('practice.summary.exercises')}
                </h3>
                <ol className="flex flex-col divide-y divide-divider">
                    {exercises.map((exercise, index) => {
                        const result = results[exercise.key];
                        const state = segmentState(result);

                        return (
                            <li
                                key={exercise.key}
                                className="flex min-h-11 flex-wrap items-center justify-between gap-2 py-2"
                            >
                                <span className="text-body text-ink">
                                    {t('practice.summary.row', {
                                        number: index + 1,
                                    })}
                                </span>
                                <span className="flex items-center gap-3">
                                    <span
                                        data-state={state}
                                        className="text-body-sm text-ink-secondary"
                                    >
                                        {t(
                                            `practice.player.state.${stateLine(result)}`,
                                            {
                                                score: result?.score ?? 0,
                                            },
                                        )}
                                    </span>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        className="min-h-11"
                                        onClick={() => onTryAgain(index)}
                                        aria-label={t(
                                            'practice.summary.try_again_label',
                                            {
                                                number: index + 1,
                                            },
                                        )}
                                    >
                                        <RotateCcw aria-hidden="true" />
                                        {t('practice.player.try_again')}
                                    </Button>
                                </span>
                            </li>
                        );
                    })}
                </ol>
            </div>

            <div className="flex flex-col gap-3 border-t border-border pt-5">
                {lesson.status === 'completed' ? (
                    <p className="flex min-h-11 items-center gap-2 text-body-sm font-semibold text-success-text">
                        <CircleCheck aria-hidden="true" className="size-5" />
                        {t('practice.summary.completed')}
                    </p>
                ) : (
                    <>
                        <p className="text-body-sm text-ink-secondary">
                            {t('practice.summary.note')}
                        </p>
                        <Button
                            type="button"
                            size="lg"
                            className="self-start"
                            disabled={busy}
                            onClick={markComplete}
                        >
                            {t('practice.summary.complete')}
                        </Button>
                    </>
                )}
                <Link
                    href={show(lesson.key)}
                    className="inline-flex min-h-11 items-center self-start text-body-sm font-semibold text-accent-strong underline-offset-4 hover:underline"
                >
                    {t('practice.summary.lesson')}
                </Link>
            </div>
        </section>
    );
}
