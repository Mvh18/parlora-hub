import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { ContinueCard } from '@/components/home/continue-card';
import { LevelPath } from '@/components/home/level-path';
import { useTrans } from '@/hooks/use-trans';
import { firstName, greetingKey } from '@/lib/greeting';
import type { HomeProps } from '@/types';

export default function Home({
    continueLesson,
    currentUnit,
    levels,
    examNotice,
}: HomeProps) {
    const { auth } = usePage().props;
    const { t } = useTrans();
    // Read the clock once: the greeting stays put while the page is open.
    const [greeting] = useState(() => greetingKey(new Date()));
    const hasLessons = levels.length > 0;
    const moreLocked = levels.some(
        ({ access, state }) =>
            access.status === 'locked' &&
            state !== 'coming_soon' &&
            state !== 'completed',
    );

    return (
        <>
            <Head title={t('home.head')} />
            <div className="flex min-w-0 flex-1 flex-col gap-8 px-[clamp(20px,4vw,48px)] py-9">
                <header className="flex flex-col gap-1.5">
                    <h1 className="font-display text-display font-bold text-ink">
                        {t(greeting, {
                            name: firstName(auth.user.name),
                        })}
                    </h1>
                    {hasLessons && (
                        <p className="text-body text-ink-muted">
                            {currentUnit === null
                                ? t('home.subtitle.done')
                                : t('home.subtitle.current', {
                                      position: currentUnit.position,
                                      level: currentUnit.levelCode,
                                      title: currentUnit.title,
                                  })}
                        </p>
                    )}
                </header>

                {hasLessons ? (
                    <>
                        <ContinueCard
                            lesson={continueLesson}
                            moreLocked={moreLocked}
                        />
                        <LevelPath levels={levels} notice={examNotice} />
                    </>
                ) : (
                    <section
                        aria-labelledby="home-empty-title"
                        className="max-w-xl bubble-bl border border-border bg-surface p-8"
                    >
                        <h2
                            id="home-empty-title"
                            className="font-display text-h2 font-bold text-ink"
                        >
                            {t('home.empty.title')}
                        </h2>
                        <p className="mt-2 text-body text-ink-secondary">
                            {t('home.empty.body')}
                        </p>
                    </section>
                )}
            </div>
        </>
    );
}
