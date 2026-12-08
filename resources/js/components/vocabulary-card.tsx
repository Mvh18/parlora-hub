import { Volume2 } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { UseSpeechReturn } from '@/hooks/use-speech';
import { useTrans } from '@/hooks/use-trans';
import type { TheoryLocale, VocabularyItem } from '@/types';

type VocabularyCardProps = {
    item: VocabularyItem;
    /** The theory locale; a missing meaning falls back to English. */
    locale: TheoryLocale;
    /** One speech instance shared by every card on the page. */
    speech: UseSpeechReturn;
};

/**
 * One vocabulary item: term, kind, meaning and example, with buttons to hear
 * the term and the example when the device has an English voice.
 */
export function VocabularyCard({ item, locale, speech }: VocabularyCardProps) {
    const { t } = useTrans();
    const { example } = item;
    const meaning = item.meaning[locale] ?? item.meaning.en;

    return (
        <article className="flex min-w-0 flex-col gap-2 rounded-card border border-border bg-surface p-4">
            <div className="flex items-start justify-between gap-2">
                <div className="flex min-w-0 flex-col items-start gap-1">
                    <h3
                        lang="en"
                        className="font-display text-h3 font-bold break-words text-ink"
                    >
                        {item.term}
                    </h3>
                    <Badge variant="secondary">
                        {t(`lessons.vocabulary.kind.${item.kind}`)}
                    </Badge>
                </div>
                {speech.supported && (
                    <ListenButton
                        label={t('lessons.vocabulary.listen_term', {
                            term: item.term,
                        })}
                        onListen={() => speech.speak(item.term)}
                    />
                )}
            </div>
            {meaning !== undefined && (
                <p
                    lang={item.meaning[locale] === undefined ? 'en' : locale}
                    className="text-body text-ink-secondary"
                >
                    {meaning}
                </p>
            )}
            {example !== null && (
                <div className="flex items-center justify-between gap-2 border-t border-border pt-2">
                    <p lang="en" className="text-body-sm text-ink italic">
                        {example}
                    </p>
                    {speech.supported && (
                        <ListenButton
                            label={t('lessons.vocabulary.listen_example', {
                                term: item.term,
                            })}
                            onListen={() => speech.speak(example)}
                        />
                    )}
                </div>
            )}
        </article>
    );
}

function ListenButton({
    label,
    onListen,
}: {
    label: string;
    onListen: () => void;
}) {
    return (
        <Button
            type="button"
            variant="ghost"
            size="icon"
            aria-label={label}
            title={label}
            onClick={onListen}
            className="shrink-0 text-accent-strong"
        >
            <Volume2 aria-hidden="true" className="size-5" />
        </Button>
    );
}
