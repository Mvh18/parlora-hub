import { Check, Lock } from 'lucide-react';
import { useTrans } from '@/hooks/use-trans';
import type { Translator } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { HomeExamNotice, HomeLevel } from '@/types';

/**
 * Every level with the learner's progress: a horizontal track from small
 * screens up, stacked on phones. Levels without lessons read "Coming soon",
 * which wins over every other state; locked levels read "Locked", dimmed and
 * without a percentage; passed levels read "Passed with N%". The exam notice
 * for the current level sits under the track.
 */
export function LevelPath({
    levels,
    notice = null,
}: {
    levels: HomeLevel[];
    notice?: HomeExamNotice | null;
}) {
    const { t, choice } = useTrans();

    return (
        <section
            aria-labelledby="home-levels-title"
            className="flex flex-col gap-5 rounded-card border border-border bg-surface p-6"
        >
            <h2
                id="home-levels-title"
                className="font-display text-h2 font-bold text-ink"
            >
                {t('home.levels.title')}
            </h2>
            <ol className="grid gap-5 sm:auto-cols-fr sm:grid-flow-col sm:gap-3">
                {levels.map((level) => (
                    <LevelStep key={level.key} level={level} />
                ))}
            </ol>
            {notice !== null && (
                <p
                    data-reason={notice.reason}
                    className="rounded-control bg-accent-tint px-4 py-3 text-body-sm font-semibold text-accent-strong"
                >
                    {noticeText(notice, { t, choice })}
                </p>
            )}
        </section>
    );
}

/** The notice's sentence, from `home.examNotice.*`. */
function noticeText(notice: HomeExamNotice, { t, choice }: Translator): string {
    const level = notice.levelCode;

    switch (notice.reason) {
        case 'lessons_pending':
            return choice(
                'home.examNotice.lessons_pending',
                notice.remaining ?? 0,
                { level },
            );
        case 'accuracy_low':
            return t('home.examNotice.accuracy_low', {
                level,
                accuracy: notice.accuracy ?? 0,
            });
        case 'ready':
            return t('home.examNotice.ready', { level });
    }
}

function LevelStep({ level }: { level: HomeLevel }) {
    const { t } = useTrans();
    const codeId = `home-level-${level.key}`;
    const soon = level.state === 'coming_soon';
    const locked = !soon && level.access.status === 'locked';
    const passed = !soon && level.access.status === 'passed';
    const dimmed = soon || locked;
    const percentage = level.percentage ?? 0;
    const stateText = t(`home.levels.state.${level.state}`, { percentage });

    return (
        <li
            data-state={level.state}
            data-access={soon ? undefined : level.access.status}
            className="flex min-w-0 flex-col gap-3 sm:min-w-28"
        >
            {dimmed ? (
                <div
                    aria-hidden="true"
                    className="h-2.5 rounded-pill bg-border"
                />
            ) : (
                <div
                    role="progressbar"
                    aria-labelledby={codeId}
                    aria-valuemin={0}
                    aria-valuemax={100}
                    aria-valuenow={percentage}
                    aria-valuetext={stateText}
                    className="h-2.5 overflow-hidden rounded-pill bg-border"
                >
                    <div
                        className={cn(
                            'h-full rounded-pill',
                            level.state === 'completed' || passed
                                ? 'bg-success'
                                : 'bg-accent-strong',
                        )}
                        style={{ width: `${percentage}%` }}
                    />
                </div>
            )}
            <div className="flex flex-col gap-1">
                <span
                    id={codeId}
                    className={cn(
                        'font-display text-h3 font-bold',
                        dimmed ? 'text-ink-subtle' : 'text-ink',
                    )}
                >
                    {level.code}
                </span>
                <span
                    className={cn(
                        'text-body-sm',
                        dimmed ? 'text-ink-muted' : 'text-ink-secondary',
                    )}
                >
                    {level.title}
                </span>
                <span
                    className={cn(
                        'flex items-center gap-1.5 text-caption font-semibold',
                        (passed || (!dimmed && level.state === 'completed')) &&
                            'text-success-text',
                        !dimmed &&
                            !passed &&
                            level.state === 'in_progress' &&
                            'text-accent-strong',
                        (dimmed ||
                            (!passed && level.state === 'not_started')) &&
                            'text-ink-muted',
                    )}
                >
                    {locked && <Lock aria-hidden="true" className="size-4" />}
                    {(passed || (!dimmed && level.state === 'completed')) && (
                        <Check aria-hidden="true" className="size-4" />
                    )}
                    {locked
                        ? t('levels.status.locked')
                        : passed
                          ? t('levels.status.passed', {
                                score: level.access.score ?? 0,
                            })
                          : stateText}
                </span>
            </div>
        </li>
    );
}
