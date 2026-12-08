import { Markdown } from '@/components/markdown';
import { Badge } from '@/components/ui/badge';
import { useTrans } from '@/hooks/use-trans';
import type { LessonPassage } from '@/types';

/**
 * The reading texts and listening audio of a skills lesson. Practice with
 * them arrives with the exercise player; for now the learner reads and
 * listens. Renders nothing when the lesson has no passages.
 */
export function LessonPassages({ passages }: { passages: LessonPassage[] }) {
    const { t } = useTrans();

    if (passages.length === 0) {
        return null;
    }

    return (
        <section
            aria-labelledby="lesson-passages"
            className="flex min-w-0 flex-col gap-4 rounded-card border border-border bg-surface p-5 sm:p-7"
        >
            <div className="flex flex-col gap-1">
                <h2
                    id="lesson-passages"
                    className="font-display text-h2 font-bold text-ink"
                >
                    {t('lessons.passages.title')}
                </h2>
                <p className="text-body-sm text-ink-secondary">
                    {t('lessons.passages.notice')}
                </p>
            </div>
            {passages.map((passage) => (
                <PassageItem key={passage.key} passage={passage} />
            ))}
        </section>
    );
}

function PassageItem({ passage }: { passage: LessonPassage }) {
    const { t } = useTrans();
    const headingId = `passage-${passage.key.replaceAll('.', '-')}`;

    return (
        <article
            aria-labelledby={headingId}
            className="flex min-w-0 flex-col gap-3 border-t border-border pt-4"
        >
            <div className="flex flex-wrap items-center gap-2">
                <h3
                    id={headingId}
                    className="font-display text-h3 font-bold text-ink"
                >
                    {passage.title}
                </h3>
                <Badge variant="secondary">
                    {t(`lessons.passages.kind.${passage.kind}`)}
                </Badge>
            </div>
            {passage.kind === 'reading' && passage.body !== null && (
                <Markdown>{passage.body}</Markdown>
            )}
            {passage.kind === 'listening' &&
                (passage.audioUrl !== null ? (
                    <audio
                        controls
                        preload="none"
                        src={passage.audioUrl}
                        aria-label={t('lessons.passages.player', {
                            title: passage.title,
                        })}
                        className="w-full"
                    />
                ) : (
                    <p className="text-body-sm text-ink-muted">
                        {t('lessons.passages.audio_coming_soon')}
                    </p>
                ))}
        </article>
    );
}
