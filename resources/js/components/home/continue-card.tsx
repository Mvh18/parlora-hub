import { Link } from '@inertiajs/react';
import { ExerciseProgress } from '@/components/exercise-progress';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import { index, show } from '@/routes/lessons';
import type { ContinueLesson } from '@/types';

/**
 * "Continue where you left off": the lesson to study next, or a note that
 * every lesson is done, or every one open to them while `moreLocked` levels
 * still have lessons. Start for a lesson never opened, Continue otherwise.
 * The count of answered exercises shows once the lesson has any.
 */
export function ContinueCard({
    lesson,
    moreLocked = false,
}: {
    lesson: ContinueLesson | null;
    moreLocked?: boolean;
}) {
    const { t } = useTrans();

    if (lesson === null) {
        const reason = moreLocked ? 'locked' : 'done';

        return (
            <section
                aria-labelledby="home-continue-title"
                className="flex max-w-xl flex-col gap-4 bubble-bl border border-border bg-surface p-6"
            >
                <h2
                    id="home-continue-title"
                    className="font-display text-h2 font-bold text-ink"
                >
                    {t(`home.continue.${reason}.title`)}
                </h2>
                <p className="text-body text-ink-secondary">
                    {t(`home.continue.${reason}.body`)}
                </p>
                <Button
                    asChild
                    variant="outline"
                    size="lg"
                    className="self-start"
                >
                    <Link href={index()}>{t('home.continue.done.link')}</Link>
                </Button>
            </section>
        );
    }

    const action = t(
        lesson.status === 'in_progress'
            ? 'home.continue.resume'
            : 'home.continue.start',
    );

    return (
        <section
            aria-labelledby="home-continue-title"
            className="flex max-w-xl flex-col gap-4 bubble-bl border border-border bg-surface p-6"
        >
            <p className="text-body-sm text-ink-muted">
                {t('home.continue.eyebrow')}
            </p>
            <div className="flex flex-col gap-1.5">
                <h2
                    id="home-continue-title"
                    className="font-display text-h2 font-bold text-ink"
                >
                    {lesson.title}
                </h2>
                <p className="text-body-sm text-ink-muted">
                    {t('home.continue.where', {
                        position: lesson.unit.position,
                        level: lesson.level.code,
                        type: t(`lessons.type.${lesson.type}`),
                    })}
                </p>
            </div>
            {lesson.exercises.total > 0 && (
                <ExerciseProgress
                    count={lesson.exercises}
                    label="home.continue.exercises"
                />
            )}
            <Button asChild size="lg" className="self-start">
                <Link
                    href={show(lesson.key)}
                    aria-label={t('home.continue.action_label', {
                        action,
                        title: lesson.title,
                    })}
                >
                    {action}
                </Link>
            </Button>
        </section>
    );
}
