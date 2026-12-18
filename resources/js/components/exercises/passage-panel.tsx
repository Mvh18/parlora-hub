import { useState } from 'react';
import { Markdown } from '@/components/markdown';
import { useIsMobile } from '@/hooks/use-mobile';
import { useTrans } from '@/hooks/use-trans';
import type { PracticePassage } from '@/types';

/**
 * The passage an exercise uses. A reading text sits in a disclosure, open
 * on wide screens and collapsed on narrow ones; a listening passage is its
 * audio player. No transcript ever reaches the page.
 */
export function PassagePanel({ passage }: { passage: PracticePassage }) {
    const { t } = useTrans();
    const isMobile = useIsMobile();
    // Follows the screen width until the learner opens or closes it.
    const [chosen, setChosen] = useState<boolean | null>(null);
    const open = chosen ?? !isMobile;

    if (passage.kind === 'listening') {
        return (
            <section className="flex flex-col gap-2 rounded-card border border-border bg-canvas p-4">
                <h3 className="text-body-sm font-semibold text-ink">
                    {t('practice.passage.listening', { title: passage.title })}
                </h3>
                {passage.audioUrl !== null ? (
                    <audio
                        controls
                        preload="none"
                        src={passage.audioUrl}
                        aria-label={t('practice.passage.player', {
                            title: passage.title,
                        })}
                        className="w-full"
                    />
                ) : (
                    <p className="text-body-sm text-ink-muted">
                        {t('practice.passage.audio_coming_soon')}
                    </p>
                )}
            </section>
        );
    }

    return (
        <details
            open={open}
            onToggle={(event) => {
                if (event.currentTarget.open !== open) {
                    setChosen(event.currentTarget.open);
                }
            }}
            className="rounded-card border border-border bg-canvas p-4"
        >
            <summary className="flex min-h-11 cursor-pointer items-center text-body-sm font-semibold text-ink">
                {t('practice.passage.reading', { title: passage.title })}
            </summary>
            {passage.body !== null && (
                <div className="mt-3">
                    <Markdown>{passage.body}</Markdown>
                </div>
            )}
        </details>
    );
}
