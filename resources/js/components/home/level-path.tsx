import { Check } from 'lucide-react';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import type { HomeLevel } from '@/types';

/**
 * Every level with the learner's progress: a horizontal track from small
 * screens up, stacked on phones. Levels without lessons read "Coming soon",
 * dimmed and without a percentage.
 */
export function LevelPath({ levels }: { levels: HomeLevel[] }) {
    const { t } = useTrans();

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
        </section>
    );
}

function LevelStep({ level }: { level: HomeLevel }) {
    const { t } = useTrans();
    const codeId = `home-level-${level.key}`;
    const soon = level.state === 'coming_soon';
    const percentage = level.percentage ?? 0;

    return (
        <li
            data-state={level.state}
            className="flex min-w-0 flex-col gap-3 sm:min-w-28"
        >
            {soon ? (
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
                    aria-valuetext={t(`home.levels.state.${level.state}`, {
                        percentage,
                    })}
                    className="h-2.5 overflow-hidden rounded-pill bg-border"
                >
                    <div
                        className={cn(
                            'h-full rounded-pill',
                            level.state === 'completed'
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
                        soon ? 'text-ink-subtle' : 'text-ink',
                    )}
                >
                    {level.code}
                </span>
                <span
                    className={cn(
                        'text-body-sm',
                        soon ? 'text-ink-muted' : 'text-ink-secondary',
                    )}
                >
                    {level.title}
                </span>
                <span
                    className={cn(
                        'flex items-center gap-1.5 text-caption font-semibold',
                        level.state === 'completed' && 'text-success-text',
                        level.state === 'in_progress' && 'text-accent-strong',
                        (soon || level.state === 'not_started') &&
                            'text-ink-muted',
                    )}
                >
                    {level.state === 'completed' && (
                        <Check aria-hidden="true" className="size-4" />
                    )}
                    {t(`home.levels.state.${level.state}`, { percentage })}
                </span>
            </div>
        </li>
    );
}
