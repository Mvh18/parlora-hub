import { Check, X } from 'lucide-react';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';

/**
 * The inline mark beside a graded item: an icon and a word, never colour
 * alone, with the expected value next to a wrong item.
 */
export function ItemMark({
    correct,
    expected = null,
    className,
}: {
    correct: boolean;
    expected?: string | null;
    className?: string;
}) {
    const { t } = useTrans();
    const Icon = correct ? Check : X;

    return (
        <span
            className={cn(
                'inline-flex flex-wrap items-center gap-1 text-body-sm font-semibold',
                correct ? 'text-success-text' : 'text-danger',
                className,
            )}
        >
            <Icon aria-hidden="true" className="size-4 shrink-0" />
            <span>
                {correct
                    ? t('practice.feedback.right')
                    : t('practice.feedback.wrong_item')}
            </span>
            {!correct && expected !== null && (
                <span className="font-normal text-ink">
                    {t('practice.feedback.expected_item', { value: expected })}
                </span>
            )}
        </span>
    );
}

/** The outline of an item by its mark: success, danger on the canvas, or none yet. */
export function markClasses(correct: boolean | null): string {
    if (correct === null) {
        return 'border-field-border';
    }

    return correct
        ? 'border-success bg-success-soft'
        : 'border-danger bg-canvas';
}
