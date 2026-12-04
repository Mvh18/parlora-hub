import { Suspense, lazy } from 'react';
import { Skeleton } from '@/components/ui/skeleton';

// The renderer (react-markdown, remark and micromark) is only needed on pages
// that show lesson text, so it stays out of the main bundle.
const MarkdownContent = lazy(() => import('@/components/markdown-content'));

export function Markdown({
    children,
    className,
}: {
    children: string;
    className?: string;
}) {
    return (
        <Suspense
            fallback={
                <div className="flex flex-col gap-3" aria-hidden="true">
                    <Skeleton className="h-5 w-3/4" />
                    <Skeleton className="h-5 w-full" />
                    <Skeleton className="h-5 w-2/3" />
                </div>
            }
        >
            <MarkdownContent className={className}>{children}</MarkdownContent>
        </Suspense>
    );
}
