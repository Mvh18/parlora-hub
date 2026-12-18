import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, CircleCheck, Dumbbell } from 'lucide-react';
import { useState } from 'react';
import { LessonPassages } from '@/components/lesson-passages';
import { Markdown } from '@/components/markdown';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { VocabularyCard } from '@/components/vocabulary-card';
import { useSpeech } from '@/hooks/use-speech';
import { useTrans } from '@/hooks/use-trans';
import {
    complete,
    index as lessonsIndex,
    practice as lessonPractice,
    show,
    uncomplete,
} from '@/routes/lessons';
import { update as updateTheoryLocale } from '@/routes/theory-locale';
import type {
    LessonDetail,
    LessonLink,
    ExerciseCount,
    LessonShowProps,
    TheoryLocale,
} from '@/types';

export default function LessonShow({
    lesson,
    theoryLocale,
    previous,
    next,
    practice,
}: LessonShowProps) {
    const { t } = useTrans();
    const [locale, setLocale] = useState<TheoryLocale>(theoryLocale);
    const speech = useSpeech();

    const locales = (Object.keys(lesson.theory) as TheoryLocale[]).filter(
        (code) => lesson.theory[code] !== undefined,
    );
    // Content missing in the chosen locale falls back to English.
    const shown: TheoryLocale = locales.includes(locale) ? locale : 'en';
    const theory = lesson.theory[shown] ?? lesson.theory.en;

    const chooseLocale = (value: string) => {
        if (value !== 'en' && value !== 'es') {
            return;
        }

        // Switch at once; remember the choice in the background.
        setLocale(value);
        router.put(
            updateTheoryLocale.url(),
            { theory_locale: value },
            { preserveScroll: true, preserveState: true, only: [] },
        );
    };

    return (
        <>
            <Head title={lesson.title} />
            <div className="mx-auto flex w-full max-w-3xl min-w-0 flex-1 flex-col gap-6 px-[clamp(20px,4vw,48px)] py-9">
                <Link
                    href={lessonsIndex()}
                    className="inline-flex min-h-11 w-fit items-center gap-2 rounded-control text-body-sm font-semibold text-accent-strong focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <ArrowLeft aria-hidden="true" className="size-4" />
                    {t('lessons.show.back')}
                </Link>

                <LessonHeader lesson={lesson} />

                <section
                    aria-labelledby="lesson-theory"
                    className="flex min-w-0 flex-col gap-3 rounded-card border border-border bg-surface p-5 sm:p-7"
                >
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2
                            id="lesson-theory"
                            className="font-display text-h2 font-bold text-ink"
                        >
                            {t('lessons.show.theory')}
                        </h2>
                        {locales.length > 1 && (
                            <ToggleGroup
                                type="single"
                                variant="outline"
                                value={shown}
                                onValueChange={chooseLocale}
                                aria-label={t('lessons.show.locale.label')}
                            >
                                {locales.map((code) => (
                                    <ToggleGroupItem
                                        key={code}
                                        value={code}
                                        aria-label={t(
                                            `lessons.show.locale.${code}`,
                                        )}
                                        className="min-h-11 min-w-11 px-3 text-body-sm font-semibold"
                                    >
                                        {t(`lessons.show.locale.${code}_short`)}
                                    </ToggleGroupItem>
                                ))}
                            </ToggleGroup>
                        )}
                    </div>
                    {theory === undefined ? (
                        <p className="text-body text-ink-secondary">
                            {t('lessons.show.no_theory')}
                        </p>
                    ) : (
                        <Markdown>{theory}</Markdown>
                    )}
                </section>

                {lesson.vocabulary.length > 0 && (
                    <section
                        aria-labelledby="lesson-vocabulary"
                        className="flex min-w-0 flex-col gap-3"
                    >
                        <h2
                            id="lesson-vocabulary"
                            className="font-display text-h2 font-bold text-ink"
                        >
                            {t('lessons.vocabulary.title')}
                        </h2>
                        <ul className="grid gap-3 sm:grid-cols-2">
                            {lesson.vocabulary.map((item) => (
                                <li key={item.key} className="min-w-0">
                                    <VocabularyCard
                                        item={item}
                                        locale={locale}
                                        speech={speech}
                                    />
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                <LessonPassages passages={lesson.passages} />

                <PracticeAction lessonKey={lesson.key} count={practice} />

                <CompletionBar lesson={lesson} />

                <LessonNavigation previous={previous} next={next} />
            </div>
        </>
    );
}

function LessonHeader({ lesson }: { lesson: LessonDetail }) {
    const { t } = useTrans();

    return (
        <header className="flex flex-col gap-2">
            <p className="text-caption font-semibold tracking-wide text-ink-muted uppercase">
                {t('lessons.show.where', {
                    code: lesson.level.code,
                    position: lesson.unit.position,
                    title: lesson.unit.title,
                })}
            </p>
            <h1 className="font-display text-display font-bold text-ink">
                {lesson.title}
            </h1>
            <div>
                <Badge variant="secondary">
                    {t(`lessons.type.${lesson.type}`)}
                </Badge>
            </div>
        </header>
    );
}

function CompletionBar({ lesson }: { lesson: LessonDetail }) {
    const { t } = useTrans();
    const [busy, setBusy] = useState(false);
    const done = lesson.status === 'completed';

    const send = (action: 'post' | 'delete') => {
        const url = (action === 'post' ? complete : uncomplete).url(lesson.key);

        router[action](
            url,
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setBusy(true),
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <div className="flex flex-wrap items-center gap-3">
            {done ? (
                <>
                    <p className="flex min-h-11 items-center gap-2 text-body-sm font-semibold text-success-text">
                        <CircleCheck aria-hidden="true" className="size-5" />
                        {t('lessons.show.completed')}
                    </p>
                    <Button
                        type="button"
                        variant="outline"
                        disabled={busy}
                        onClick={() => send('delete')}
                    >
                        {t('lessons.show.undo')}
                    </Button>
                </>
            ) : (
                <Button
                    type="button"
                    disabled={busy}
                    onClick={() => send('post')}
                >
                    {t('lessons.show.complete')}
                </Button>
            )}
        </div>
    );
}

function LessonNavigation({
    previous,
    next,
}: {
    previous: LessonLink | null;
    next: LessonLink | null;
}) {
    const { t } = useTrans();

    if (previous === null && next === null) {
        return null;
    }

    const linkClass =
        'flex min-h-11 min-w-0 flex-1 flex-col gap-0.5 rounded-card border border-border bg-surface p-4 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

    return (
        <nav
            aria-label={t('lessons.show.navigation')}
            className="flex flex-col gap-3 sm:flex-row"
        >
            {previous !== null ? (
                <Link
                    href={show(previous.key)}
                    rel="prev"
                    className={linkClass}
                >
                    <span className="flex items-center gap-1 text-caption font-semibold text-ink-muted">
                        <ArrowLeft aria-hidden="true" className="size-4" />
                        {t('lessons.show.previous')}
                    </span>
                    <span className="text-body-sm font-semibold text-ink">
                        {previous.title}
                    </span>
                </Link>
            ) : (
                <span className="hidden flex-1 sm:block" />
            )}
            {next !== null && (
                <Link
                    href={show(next.key)}
                    rel="next"
                    className={`${linkClass} sm:items-end sm:text-right`}
                >
                    <span className="flex items-center gap-1 text-caption font-semibold text-ink-muted">
                        {t('lessons.show.next')}
                        <ArrowRight aria-hidden="true" className="size-4" />
                    </span>
                    <span className="text-body-sm font-semibold text-ink">
                        {next.title}
                    </span>
                </Link>
            )}
        </nav>
    );
}

/** The way into the lesson's exercises; absent while it has none. */
function PracticeAction({
    lessonKey,
    count,
}: {
    lessonKey: string;
    count: ExerciseCount;
}) {
    const { t } = useTrans();

    if (count.total === 0) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center gap-3 rounded-card border border-border bg-surface p-4">
            <Button asChild size="lg">
                <Link href={lessonPractice(lessonKey)}>
                    <Dumbbell aria-hidden="true" />
                    {t('lessons.show.practice.action')}
                </Link>
            </Button>
            <p className="text-body-sm text-ink-secondary">
                {t('lessons.show.practice.completed', {
                    answered: count.answered,
                    total: count.total,
                })}
            </p>
        </div>
    );
}
