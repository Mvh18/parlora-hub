import { Head, Link } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import { home } from '@/routes';

/**
 * A 403 from a study route, rendered inside the app shell: the content
 * belongs to a level the learner has not unlocked.
 */
export default function Forbidden() {
    const { t } = useTrans();

    return (
        <>
            <Head title={t('levels.forbidden.head')} />
            <div className="mx-auto flex w-full max-w-xl min-w-0 flex-1 flex-col items-start justify-center gap-4 px-[clamp(20px,4vw,48px)] py-9">
                <span className="inline-flex size-12 items-center justify-center rounded-full bg-accent-tint text-accent-strong">
                    <Lock aria-hidden="true" className="size-6" />
                </span>
                <h1 className="font-display text-display font-bold text-ink">
                    {t('levels.forbidden.title')}
                </h1>
                <p className="text-body text-ink-muted">
                    {t('levels.forbidden.body')}
                </p>
                <Button asChild>
                    <Link href={home()}>{t('levels.forbidden.home')}</Link>
                </Button>
            </div>
        </>
    );
}
