import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { ExercisePlayer } from '@/components/exercises/exercise-player';
import { useTrans } from '@/hooks/use-trans';
import { index as practiceIndex } from '@/routes/practice';
import type { PracticeShowProps } from '@/types';

/**
 * One lesson's exercise player. The props carry exercise shapes and last
 * results only; every answer is graded by the server.
 */
export default function PracticeShow(props: PracticeShowProps) {
    const { t } = useTrans();
    const { lesson } = props;

    return (
        <>
            <Head title={t('practice.player.head', { title: lesson.title })} />
            <div className="flex min-w-0 flex-1 flex-col gap-6 px-[clamp(20px,4vw,48px)] py-9">
                <header className="flex max-w-3xl flex-col gap-2">
                    <Link
                        href={practiceIndex()}
                        className="inline-flex min-h-11 items-center gap-1.5 self-start text-body-sm font-semibold text-accent-strong underline-offset-4 hover:underline"
                    >
                        <ArrowLeft aria-hidden="true" className="size-4" />
                        {t('practice.player.back')}
                    </Link>
                    <p className="text-body-sm text-ink-muted">
                        {t('practice.player.where', {
                            code: lesson.level.code,
                            position: lesson.unit.position,
                            title: lesson.unit.title,
                        })}
                    </p>
                    <h1 className="font-display text-display font-bold text-ink">
                        {lesson.title}
                    </h1>
                </header>
                <div className="w-full max-w-3xl">
                    <ExercisePlayer key={lesson.key} {...props} />
                </div>
            </div>
        </>
    );
}
