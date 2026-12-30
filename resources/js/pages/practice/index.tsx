import { Head, Link } from '@inertiajs/react';
import { ArrowRight, Lock } from 'lucide-react';
import { ExerciseProgress } from '@/components/exercise-progress';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import { practice } from '@/routes/lessons';
import type {
    PracticeContinueLesson,
    PracticeIndexProps,
    PracticeLesson,
    PracticeLevel,
    PracticeUnit,
} from '@/types';

/**
 * The Practice section: what to practise next, then every level with
 * lessons, unit by unit, with how many exercises each lesson has answered.
 * A locked level is a single row without links.
 *
 * Lesson actions open the lesson's exercise player.
 */
export default function PracticeIndex({
    continueLesson,
    levels,
}: PracticeIndexProps) {
    const { t } = useTrans();

    return (
        <>
            <Head title={t('practice.head')} />
            <div className="flex min-w-0 flex-1 flex-col gap-8 px-[clamp(20px,4vw,48px)] py-9">
                <header className="max-w-2xl">
                    <h1 className="font-display text-display font-bold text-ink">
                        {t('practice.title')}
                    </h1>
                    <p className="mt-2 text-body text-ink-secondary">
                        {t('practice.subtitle')}
                    </p>
                </header>

                {levels.length === 0 && (
                    <section
                        aria-labelledby="practice-empty-title"
                        className="max-w-xl bubble-bl border border-border bg-surface p-8"
                    >
                        <h2
                            id="practice-empty-title"
                            className="font-display text-h2 font-bold text-ink"
                        >
                            {t('practice.empty.title')}
                        </h2>
                        <p className="mt-2 text-body text-ink-secondary">
                            {t('practice.empty.body')}
                        </p>
                    </section>
                )}

                {continueLesson !== null && (
                    <ContinuePractice lesson={continueLesson} />
                )}

                {levels.map((level) =>
                    level.locked ? (
                        <LockedLevel key={level.key} level={level} />
                    ) : (
                        <LevelSection key={level.key} level={level} />
                    ),
                )}
            </div>
        </>
    );
}

function ContinuePractice({ lesson }: { lesson: PracticeContinueLesson }) {
    const { t } = useTrans();

    return (
        <section
            aria-labelledby="practice-continue-title"
            className="flex max-w-xl flex-col gap-4 bubble-bl border border-border bg-surface p-6"
        >
            <p className="text-body-sm text-ink-muted">
                {t('practice.continue.eyebrow')}
            </p>
            <div className="flex flex-col gap-1.5">
                <h2
                    id="practice-continue-title"
                    className="font-display text-h2 font-bold text-ink"
                >
                    {lesson.title}
                </h2>
                <p className="text-body-sm text-ink-muted">
                    {t('practice.continue.where', {
                        position: lesson.unit.position,
                        level: lesson.level.code,
                        type: t(`lessons.type.${lesson.type}`),
                    })}
                </p>
            </div>
            <ExerciseProgress count={lesson.exercises} />
            <Button asChild size="lg" className="self-start">
                <Link
                    href={practice(lesson.key)}
                    aria-label={t('practice.continue.action_label', {
                        title: lesson.title,
                    })}
                >
                    {t('practice.continue.action')}
                    <ArrowRight aria-hidden="true" />
                </Link>
            </Button>
        </section>
    );
}

function LockedLevel({ level }: { level: PracticeLevel }) {
    const { t } = useTrans();
    const headingId = `practice-level-${level.key}`;

    return (
        <section
            aria-labelledby={headingId}
            data-locked
            className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-card border border-border bg-surface p-5"
        >
            <h2
                id={headingId}
                className="font-display text-h3 font-bold text-ink-muted"
            >
                {t('practice.level.title', {
                    code: level.code,
                    title: level.title,
                })}
            </h2>
            <Badge variant="outline" className="gap-1.5">
                <Lock aria-hidden="true" className="size-3.5" />
                {t('levels.status.locked')}
            </Badge>
        </section>
    );
}

function LevelSection({ level }: { level: PracticeLevel }) {
    const { t } = useTrans();
    const headingId = `practice-level-${level.key}`;

    return (
        <section aria-labelledby={headingId} className="flex flex-col gap-4">
            <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                <h2
                    id={headingId}
                    className="font-display text-h1 font-bold text-ink"
                >
                    {t('practice.level.title', {
                        code: level.code,
                        title: level.title,
                    })}
                </h2>
                {level.accuracy !== null && (
                    <span className="text-body-sm font-semibold text-ink-secondary">
                        {t('practice.level.accuracy', {
                            code: level.code,
                            percentage: level.accuracy,
                        })}
                    </span>
                )}
            </div>

            <ol className="flex flex-col gap-6">
                {level.units.map((unit) => (
                    <UnitSection key={unit.key} unit={unit} />
                ))}
            </ol>
        </section>
    );
}

function UnitSection({ unit }: { unit: PracticeUnit }) {
    const { t } = useTrans();
    const headingId = `practice-unit-${unit.key}`;

    return (
        <li aria-labelledby={headingId} className="flex min-w-0 flex-col gap-3">
            <h3 id={headingId} className="flex flex-col gap-0.5">
                <span className="text-caption font-semibold tracking-wide text-ink-muted uppercase">
                    {t('practice.unit', { position: unit.position })}
                </span>
                <span className="font-display text-h3 font-bold text-ink">
                    {unit.title}
                </span>
            </h3>
            <ul className="grid gap-4 md:grid-cols-2">
                {unit.lessons.map((lesson) => (
                    <LessonCard key={lesson.key} lesson={lesson} />
                ))}
            </ul>
        </li>
    );
}

function LessonCard({ lesson }: { lesson: PracticeLesson }) {
    const { t } = useTrans();

    return (
        <li
            data-action={lesson.action ?? 'none'}
            className="flex min-w-0 flex-col gap-4 rounded-card border border-border bg-surface p-5"
        >
            <div className="flex flex-col gap-1.5">
                <h4 className="font-display text-h3 font-bold text-ink">
                    {lesson.title}
                </h4>
                <Badge variant="secondary" className="self-start">
                    {t(`lessons.type.${lesson.type}`)}
                </Badge>
            </div>

            {lesson.action === null ? (
                <p className="text-body-sm text-ink-muted">
                    {t('practice.no_exercises')}
                </p>
            ) : (
                <>
                    <ExerciseProgress
                        count={lesson.exercises}
                        label="practice.completed"
                        detail={
                            lesson.accuracy === null
                                ? null
                                : t('practice.right', {
                                      percentage: lesson.accuracy,
                                  })
                        }
                    />
                    <Button
                        asChild
                        size="lg"
                        variant={
                            lesson.action === 'start' ? 'outline' : 'default'
                        }
                        className="self-start"
                    >
                        <Link
                            href={practice(lesson.key)}
                            aria-label={t('practice.action.label', {
                                action: t(`practice.action.${lesson.action}`),
                                title: lesson.title,
                            })}
                        >
                            {t(`practice.action.${lesson.action}`)}
                        </Link>
                    </Button>
                </>
            )}
        </li>
    );
}
