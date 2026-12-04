import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vite-plus/test';
import { Markdown } from '@/components/markdown';
import { safeUrl } from '@/components/markdown-content';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

describe('Markdown', () => {
    it('renders headings, emphasis and lists', async () => {
        const { container } = render(
            <Markdown>
                {'# Title\n\n- one with *an example*\n- two\n\n1. first'}
            </Markdown>,
        );

        expect(
            await screen.findByRole('heading', { name: 'Title' }),
        ).toBeInTheDocument();
        expect(container.querySelectorAll('ul > li')).toHaveLength(2);
        expect(container.querySelectorAll('ol > li')).toHaveLength(1);
        expect(container.querySelector('li em')?.textContent).toBe(
            'an example',
        );
    });

    it('wraps a GFM table in a scrollable, focusable container', async () => {
        const { container } = render(
            <Markdown>{'| I | am |\n| --- | --- |\n| you | are |\n'}</Markdown>,
        );

        const wrapper = await screen.findByRole('region', {
            name: 'Scrollable table',
        });

        expect(wrapper.className).toMatch(/overflow-x-auto/);
        expect(wrapper).toHaveAttribute('tabindex', '0');
        expect(wrapper.querySelector('table')).not.toBeNull();
        expect(container.querySelectorAll('th')).toHaveLength(2);
    });

    it('never renders raw HTML from the source', async () => {
        const { container } = render(
            <Markdown>
                {
                    'Safe text\n\n<script>alert(1)</script>\n\n<img src=x onerror=alert(1)>\n\nAfter'
                }
            </Markdown>,
        );

        await screen.findByText('Safe text');

        expect(container.querySelector('script')).toBeNull();
        expect(container.querySelector('img')).toBeNull();
        expect(container.querySelector('[onerror]')).toBeNull();
        expect(screen.getByText('After')).toBeInTheDocument();
    });

    it('neutralises a javascript: link', async () => {
        const { container } = render(
            <Markdown>{'[click me](javascript:alert(1))'}</Markdown>,
        );

        await screen.findByText('click me');

        expect(container.innerHTML).not.toMatch(/javascript:/i);
    });

    it('keeps safe links and marks them noopener', async () => {
        render(
            <Markdown>
                {
                    '[site](https://example.com) and [mail](mailto:a@b.co) and [here](#top)'
                }
            </Markdown>,
        );

        const site = await screen.findByRole('link', { name: 'site' });

        expect(site).toHaveAttribute('href', 'https://example.com');
        expect(site).toHaveAttribute('rel', 'noopener noreferrer');
        expect(screen.getByRole('link', { name: 'mail' })).toHaveAttribute(
            'href',
            'mailto:a@b.co',
        );
        expect(screen.getByRole('link', { name: 'here' })).toHaveAttribute(
            'href',
            '#top',
        );
    });
});

describe('safeUrl', () => {
    it.each([
        ['https://example.com/a?b=1', 'https://example.com/a?b=1'],
        ['HTTP://example.com', 'HTTP://example.com'],
        ['mailto:a@b.co', 'mailto:a@b.co'],
        ['/lessons/a1.u01.l01', '/lessons/a1.u01.l01'],
        ['#anchor', '#anchor'],
    ])('keeps %s', (url, expected) => {
        expect(safeUrl(url)).toBe(expected);
    });

    it.each([
        'javascript:alert(1)',
        'JaVaScRiPt:alert(1)',
        ' javascript:alert(1)',
        'data:text/html;base64,AAAA',
        'vbscript:x',
        'irc://host/channel',
        'java\nscript:alert(1)',
    ])('drops %s', (url) => {
        expect(safeUrl(url)).toBeNull();
    });
});
