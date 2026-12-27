import { Head, Link } from '@inertiajs/react';
import { CircleCheck, CircleDashed, Lock } from 'lucide-react';
import { useEffect } from 'react';
import { Badge } from '@/components/ui/badge';
import { useTrans } from '@/hooks/use-trans';
import { show } from '@/routes/lessons';
import type {
    CourseLevel,
    LessonStatus,
    LessonSummary,
    LessonsIndexProps,
    UnitSummary,
} from '@/types';

export default function LessonsIndex({
    levels,
    comingSoon,
    continueUnit,
}: LessonsIndexProps) {
    const { t } = useTrans();

    // Land on the unit the learner is working through, not at the top of A1.
    useEffect(() => {
        if (continueUnit === null) {
            return;
        }

        document
            .getElementById(unitAnchor(continueUnit))
            ?.scrollIntoView?.({ block: 'start' });
    }, [continueUnit]);

    return (
        <>
            <Head title={t('lessons.head')} />
            <div className="flex min-w-0 flex-1 flex-col gap-8 px-[clamp(20px,4vw,48px)] py-9">
                <header className="max-w-2xl">
                    <h1 className="font-display text-display font-bold text-ink">
                        {t('lessons.title')}
                    </h1>
                    <p className="mt-2 text-body text-ink-secondary">
                        {t('lessons.subtitle')}
                    </p>
                </header>

                {levels.length === 0 && (
                    <section
                        aria-labelledby="lessons-empty-title"
                        className="max-w-xl bubble-bl border border-border bg-surface p-8"
                    >
                        <h2
                            id="lessons-empty-title"
                            className="font-display text-h2 font-bold text-ink"
                        >
                            {t('lessons.empty.title')}
                        </h2>
                        <p className="mt-2 text-body text-ink-secondary">
                            {t('lessons.empty.body')}
                        </p>
                    </section>
                )}

                {levels.map((level) => (
                    <LevelSection key={level.key} level={level} />
                ))}

                {comingSoon.length > 0 && (
                    <section
                        aria-labelledby="lessons-coming-soon"
                        className="flex flex-col gap-3"
                    >
                        <h2
                            id="lessons-coming-soon"
                            className="font-display text-h2 font-bold text-ink"
                        >
                            {t('lessons.coming_soon.title')}
                        </h2>
                        <p className="text-body-sm text-ink-secondary">
                            {t('lessons.coming_soon.body')}
                        </p>
                        <ul className="flex flex-wrap gap-2">
                            {comingSoon.map((level) => (
                                <li
                                    key={level.key}
                                    className="rounded-pill border border-border bg-surface px-3 py-1.5 text-body-sm text-ink-muted"
                                >
                                    {t('lessons.level', {
                                        code: level.code,
                                        title: level.title,
                                    })}
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </>
    );
}

function unitAnchor(key: string): string {
    return `unit-${key}`;
}

/**
 * One level with its units. A locked level keeps its titles visible under a
 * "Locked" badge, without progress, links or lesson status.
 */
function LevelSection({ level }: { level: CourseLevel }) {
    const { t } = useTrans();
    const headingId = `level-${level.key}`;

    return (
        <section
            aria-labelledby={headingId}
            data-locked={level.locked}
            className="flex flex-col gap-4"
        >
            <div className="flex flex-col gap-2">
                <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                    <h2
                        id={headingId}
                        className="font-display text-h1 font-bold text-ink"
                    >
                        {t('lessons.level', {
                            code: level.code,
                            title: level.title,
                        })}
                    </h2>
                    {level.locked ? (
                        <Badge variant="outline" className="gap-1.5">
                            <Lock aria-hidden="true" className="size-3.5" />
                            {t('levels.status.locked')}
                        </Badge>
                    ) : (
                        <span className="text-body-sm font-semibold text-ink-secondary">
                            {t('lessons.percentage', {
                                percentage: level.percentage,
                            })}
                        </span>
                    )}
                </div>
                {!level.locked && (
                    <div
                        role="progressbar"
                        aria-labelledby={headingId}
                        aria-valuemin={0}
                        aria-valuemax={100}
                        aria-valuenow={level.percentage}
                        className="h-2 overflow-hidden rounded-pill bg-accent-tint"
                    >
                        <div
                            className="h-full rounded-pill bg-accent-strong"
                            style={{ width: `${level.percentage}%` }}
                        />
                    </div>
                )}
            </div>

            <ol className="grid gap-4 lg:grid-cols-2">
                {level.units.map((unit) => (
                    <UnitCard
                        key={unit.key}
                        unit={unit}
                        locked={level.locked}
                    />
                ))}
            </ol>
        </section>
    );
}

function UnitCard({ unit, locked }: { unit: UnitSummary; locked: boolean }) {
    const { t } = useTrans();
    const headingId = unitAnchor(unit.key);

    return (
        <li
            aria-labelledby={headingId}
            className="min-w-0 scroll-mt-6 rounded-card border border-border bg-surface p-5"
        >
            <h3 id={headingId} className="flex flex-col gap-0.5">
                <span className="text-caption font-semibold tracking-wide text-ink-muted uppercase">
                    {t('lessons.unit', { position: unit.position })}
                </span>
                <span className="font-display text-h3 font-bold text-ink">
                    {unit.title}
                </span>
            </h3>
            <ul className="mt-3 flex flex-col divide-y divide-divider">
                {unit.lessons.map((lesson) => (
                    <LessonRow
                        key={lesson.key}
                        lesson={lesson}
                        locked={locked}
                    />
                ))}
            </ul>
        </li>
    );
}

function LessonRow({
    lesson,
    locked,
}: {
    lesson: LessonSummary;
    locked: boolean;
}) {
    const { t } = useTrans();
    const type = (
        <Badge variant="secondary">{t(`lessons.type.${lesson.type}`)}</Badge>
    );

    if (locked) {
        return (
            <li className="flex min-h-11 items-center gap-3 py-2">
                <span className="min-w-0 flex-1 text-body-sm text-ink-muted">
                    {lesson.title}
                </span>
                {type}
            </li>
        );
    }

    return (
        <li data-status={lesson.status} className="flex min-h-11 items-stretch">
            <Link
                href={show(lesson.key)}
                className="flex min-h-11 min-w-0 flex-1 items-center gap-3 rounded-control py-2 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <StatusMarker status={lesson.status} />
                <span className="min-w-0 flex-1 text-body-sm text-ink">
                    {lesson.title}
                </span>
                {type}
            </Link>
        </li>
    );
}

function StatusMarker({ status }: { status: LessonStatus }) {
    const { t } = useTrans();
    const label = t(`lessons.status.${status}`);

    return (
        <span className="flex size-5 shrink-0 items-center justify-center">
            {status === 'completed' && (
                <CircleCheck
                    aria-hidden="true"
                    className="size-5 text-success"
                />
            )}
            {status === 'in_progress' && (
                <CircleDashed
                    aria-hidden="true"
                    className="size-5 text-accent-strong"
                />
            )}
            {status === 'not_started' && (
                <span
                    aria-hidden="true"
                    className="size-4 rounded-pill border-2 border-control-border"
                />
            )}
            <span className="sr-only">{label}</span>
        </span>
    );
}
