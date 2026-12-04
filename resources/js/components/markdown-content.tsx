import type { ComponentProps } from 'react';
import ReactMarkdown from 'react-markdown';
import type { Components } from 'react-markdown';
import remarkGfm from 'remark-gfm';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';

/** Links may only leave the page through these schemes. */
const SAFE_SCHEMES = new Set(['http', 'https', 'mailto']);

function hasControlCharacter(text: string): boolean {
    for (let index = 0; index < text.length; index++) {
        if (text.charCodeAt(index) <= 0x1f) {
            return true;
        }
    }

    return false;
}

/**
 * Relative and anchor links pass; any other URL needs a safe scheme. The
 * library default also allows irc and xmpp, which a lesson never needs.
 */
export function safeUrl(url: string): string | null {
    const scheme = /^([a-z][a-z0-9+.-]*):/i.exec(url.trim())?.[1];

    if (scheme === undefined) {
        // No scheme means a relative or anchor link. Control characters can
        // hide a scheme ("java\nscript:"), so they are refused.
        return hasControlCharacter(url) ? null : url;
    }

    return SAFE_SCHEMES.has(scheme.toLowerCase()) ? url : null;
}

function ScrollableTable(props: ComponentProps<'table'>) {
    const { t } = useTrans();

    return (
        <div
            role="region"
            aria-label={t('lessons.markdown.table')}
            tabIndex={0}
            className="my-4 max-w-full overflow-x-auto rounded-card border border-border focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <table className="w-full min-w-max border-collapse text-body-sm">
                {props.children}
            </table>
        </div>
    );
}

const components: Components = {
    h1: ({ children }) => (
        <h2 className="mt-8 mb-3 font-display text-h1 font-bold text-ink first:mt-0">
            {children}
        </h2>
    ),
    h2: ({ children }) => (
        <h3 className="mt-8 mb-3 font-display text-h2 font-bold text-ink first:mt-0">
            {children}
        </h3>
    ),
    h3: ({ children }) => (
        <h4 className="mt-6 mb-2 font-display text-h3 font-bold text-ink first:mt-0">
            {children}
        </h4>
    ),
    h4: ({ children }) => (
        <h5 className="mt-4 mb-2 text-body font-semibold text-ink first:mt-0">
            {children}
        </h5>
    ),
    p: ({ children }) => (
        <p className="my-3 text-body text-ink-secondary">{children}</p>
    ),
    ul: ({ children }) => (
        <ul className="my-3 list-disc space-y-1.5 pl-6 text-body text-ink-secondary marker:text-ink-muted">
            {children}
        </ul>
    ),
    ol: ({ children }) => (
        <ol className="my-3 list-decimal space-y-1.5 pl-6 text-body text-ink-secondary marker:text-ink-muted">
            {children}
        </ol>
    ),
    // Examples are written in italics inside list items: highlight them.
    em: ({ children }) => (
        <em className="rounded-control bg-accent-tint px-1 font-medium text-ink not-italic">
            {children}
        </em>
    ),
    strong: ({ children }) => (
        <strong className="font-semibold text-ink">{children}</strong>
    ),
    blockquote: ({ children }) => (
        <blockquote className="my-4 border-l-4 border-accent-soft pl-4 text-ink-secondary">
            {children}
        </blockquote>
    ),
    code: ({ children }) => (
        <code className="rounded-control bg-accent-tint px-1 py-0.5 text-body-sm text-ink">
            {children}
        </code>
    ),
    hr: () => <hr className="my-6 border-divider" />,
    a: ({ href, children }) => {
        const external = href !== undefined && /^https?:/i.test(href);

        return (
            <a
                href={href}
                rel="noopener noreferrer"
                target={external ? '_blank' : undefined}
                className="font-medium text-accent-strong underline underline-offset-2"
            >
                {children}
            </a>
        );
    },
    table: ScrollableTable,
    thead: ({ children }) => (
        <thead className="bg-accent-tint">{children}</thead>
    ),
    th: ({ children }) => (
        <th className="px-3 py-2 text-left font-semibold whitespace-nowrap text-ink">
            {children}
        </th>
    ),
    td: ({ children }) => (
        <td className="border-t border-divider px-3 py-2 text-ink-secondary">
            {children}
        </td>
    ),
};

/**
 * Markdown from lessons and passages. Raw HTML in the source is dropped
 * (`skipHtml`, no rehype-raw), links are limited to safe schemes, and wide
 * tables scroll inside their own container.
 */
export default function MarkdownContent({
    children,
    className,
}: {
    children: string;
    className?: string;
}) {
    return (
        <div className={cn('min-w-0', className)}>
            <ReactMarkdown
                remarkPlugins={[remarkGfm]}
                skipHtml
                urlTransform={safeUrl}
                components={components}
            >
                {children}
            </ReactMarkdown>
        </div>
    );
}
