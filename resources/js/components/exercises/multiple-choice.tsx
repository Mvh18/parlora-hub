import type { AnswerProps } from '@/components/exercises/answer-types';
import { ItemMark, markClasses } from '@/components/exercises/item-mark';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import type { GradedResult } from '@/types';

/**
 * A radio group, or checkboxes when several options are right. Once graded,
 * every right option and every wrong pick carries its mark.
 */
export function MultipleChoiceAnswer({
    exercise,
    value,
    onChange,
    result,
    labelledBy,
}: AnswerProps<'multiple_choice'>) {
    const { t } = useTrans();
    const { options, multiple } = exercise.content;
    const hintId = `${labelledBy}-hint`;

    const toggle = (id: string) => {
        if (!multiple) {
            onChange({ selected: [id] });

            return;
        }

        onChange({
            selected: value.selected.includes(id)
                ? value.selected.filter((selected) => selected !== id)
                : [...value.selected, id],
        });
    };

    return (
        <div
            role={multiple ? 'group' : 'radiogroup'}
            aria-labelledby={labelledBy}
            aria-describedby={hintId}
            className="flex flex-col gap-3"
        >
            <p id={hintId} className="text-body-sm text-ink-muted">
                {multiple
                    ? t('practice.answer.choose_many')
                    : t('practice.answer.choose_one')}
            </p>
            {options.map((option) => {
                const checked = value.selected.includes(option.id);
                const mark = markOf(result, option.id, checked);

                return (
                    <label
                        key={option.id}
                        className={cn(
                            'flex min-h-11 cursor-pointer flex-wrap items-center gap-3 rounded-control border px-4 py-2.5 text-body text-ink',
                            markClasses(mark),
                            checked &&
                                mark === null &&
                                'border-accent-strong bg-accent-soft',
                            result !== null && 'cursor-default',
                        )}
                    >
                        <input
                            type={multiple ? 'checkbox' : 'radio'}
                            name={exercise.key}
                            value={option.id}
                            checked={checked}
                            disabled={result !== null}
                            onChange={() => toggle(option.id)}
                            className="size-5 shrink-0 accent-accent-strong"
                        />
                        <span className="min-w-0 flex-1">{option.text}</span>
                        {mark !== null && <ItemMark correct={mark} />}
                    </label>
                );
            })}
        </div>
    );
}

/**
 * Right options are marked right when picked and wrong ("missed") when not;
 * a wrong pick is marked wrong; anything else carries no mark.
 */
function markOf(
    result: GradedResult | null,
    id: string,
    checked: boolean,
): boolean | null {
    const item = result?.items.find((candidate) => candidate.id === id);

    if (item === undefined) {
        return null;
    }

    return item.expected === null ? false : checked && item.correct;
}
