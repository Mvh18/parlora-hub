import { CircleCheck } from 'lucide-react';
import { useId } from 'react';
import type { ReactNode, Ref } from 'react';
import { Markdown } from '@/components/markdown';
import { useTrans } from '@/hooks/use-trans';
import type { RubricCriterion, SelfAssessmentStep } from '@/types';

/** Points by criterion key; a missing key is not scored yet. */
export type RubricPoints = Record<string, number>;

/** Save stays disabled until every criterion has its points. */
export function isScored(
    rubric: RubricCriterion[],
    points: RubricPoints,
): boolean {
    return rubric.every((criterion) => criterion.key in points);
}

/** The running total, "N of M", over the whole rubric. */
export function rubricTotal(
    rubric: RubricCriterion[],
    points: RubricPoints,
): { points: number; total: number } {
    return {
        points: rubric.reduce((sum, { key }) => sum + (points[key] ?? 0), 0),
        total: rubric.reduce((sum, { max_points }) => sum + max_points, 0),
    };
}

/**
 * Step two of writing and speaking: the learner's answer next to the model
 * answer, and one 0..max control per rubric criterion. Once saved it turns
 * read-only and says that the score stays out of the 80 % accuracy. The
 * title takes focus.
 */
export function SelfAssessment({
    task,
    answer,
    recordingUrl,
    step,
    points,
    onChange,
    saved,
    locale,
    titleRef,
    titleId,
}: {
    task: string;
    /** Null when a pending attempt is resumed: the server keeps the answer. */
    answer: string | null;
    /** The stored recording of a speaking answer, played instead of a text. */
    recordingUrl: string | null;
    step: SelfAssessmentStep;
    points: RubricPoints;
    onChange: (points: RubricPoints) => void;
    saved: boolean;
    /** The learner's theory language; descriptions fall back to English. */
    locale: string;
    titleRef: Ref<HTMLHeadingElement>;
    titleId: string;
}) {
    const { t } = useTrans();
    const total = rubricTotal(step.rubric, points);

    return (
        <section aria-labelledby={titleId} className="flex flex-col gap-5">
            <p className="text-body-lg whitespace-pre-line text-ink">{task}</p>

            <div className="grid gap-4 md:grid-cols-2">
                <Column title={t('practice.assessment.answer')}>
                    {recordingUrl !== null ? (
                        <audio
                            controls
                            preload="none"
                            src={recordingUrl}
                            aria-label={t('practice.answer.speaking.player')}
                            className="w-full"
                        />
                    ) : (
                        <ColumnText>
                            {answer ?? t('practice.assessment.answer_saved')}
                        </ColumnText>
                    )}
                </Column>
                {step.model_answer !== null && (
                    <Column title={t('practice.assessment.model')}>
                        <ColumnText>{step.model_answer}</ColumnText>
                    </Column>
                )}
            </div>

            {step.explanation !== null && (
                <div className="flex flex-col gap-1">
                    <p className="text-body-sm font-semibold text-ink-secondary">
                        {t('practice.feedback.explanation')}
                    </p>
                    <Markdown className="text-body text-ink">
                        {step.explanation}
                    </Markdown>
                </div>
            )}

            <div className="flex flex-col gap-1">
                <h3
                    id={titleId}
                    ref={titleRef}
                    tabIndex={-1}
                    className="flex items-center gap-2 font-display text-h3 font-bold text-ink focus:outline-none"
                >
                    {saved && (
                        <CircleCheck
                            aria-hidden="true"
                            className="size-6 shrink-0 text-success-text"
                        />
                    )}
                    {saved
                        ? t('practice.assessment.saved')
                        : t('practice.assessment.title')}
                </h3>
                <p className="text-body-sm text-ink-secondary">
                    {saved
                        ? t('practice.assessment.note')
                        : t('practice.assessment.hint')}
                </p>
            </div>

            {step.rubric.map((criterion) => (
                <CriterionScore
                    key={criterion.key}
                    criterion={criterion}
                    description={
                        criterion.description[locale] ??
                        criterion.description.en ??
                        criterion.key
                    }
                    value={points[criterion.key] ?? null}
                    disabled={saved}
                    onChange={(value) =>
                        onChange({ ...points, [criterion.key]: value })
                    }
                />
            ))}

            <p className="flex flex-wrap items-baseline gap-2 text-body text-ink">
                <span>{t('practice.assessment.total_label')}</span>
                <strong className="font-display text-h3 font-bold">
                    {t('practice.assessment.total', total)}
                </strong>
            </p>
        </section>
    );
}

function Column({ title, children }: { title: string; children: ReactNode }) {
    const id = useId();

    return (
        <section
            aria-labelledby={id}
            className="flex flex-col gap-2 rounded-card bg-canvas p-4"
        >
            <h3 id={id} className="text-body-sm font-semibold text-ink">
                {title}
            </h3>
            {children}
        </section>
    );
}

function ColumnText({ children }: { children: string }) {
    return (
        <p className="text-body break-words whitespace-pre-line text-ink">
            {children}
        </p>
    );
}

/** One criterion as a segmented radio group from 0 to its maximum. */
function CriterionScore({
    criterion,
    description,
    value,
    disabled,
    onChange,
}: {
    criterion: RubricCriterion;
    description: string;
    value: number | null;
    disabled: boolean;
    onChange: (value: number) => void;
}) {
    const name = useId();

    return (
        <fieldset disabled={disabled} className="flex min-w-0 flex-col gap-2">
            <legend className="mb-2 text-body text-ink">{description}</legend>
            <div className="flex flex-wrap gap-1.5">
                {Array.from(
                    { length: criterion.max_points + 1 },
                    (_, score) => (
                        <label
                            key={score}
                            className="inline-flex min-h-11 min-w-11 cursor-pointer items-center justify-center rounded-control border border-field-border bg-surface px-3 text-body font-semibold text-ink has-checked:border-accent-strong has-checked:bg-accent-strong has-checked:text-on-accent has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-accent-strong has-disabled:cursor-default"
                        >
                            <input
                                type="radio"
                                name={name}
                                value={score}
                                checked={value === score}
                                onChange={() => onChange(score)}
                                className="sr-only"
                            />
                            {score}
                        </label>
                    ),
                )}
            </div>
        </fieldset>
    );
}
