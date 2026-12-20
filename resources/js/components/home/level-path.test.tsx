import { render, screen, within } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { LevelPath } from '@/components/home/level-path';
import { page } from '@/test/inertia';
import type { HomeExamNotice, HomeLevel } from '@/types';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

beforeEach(() => {
    // The level and notice lines from lang/en/levels.php and lang/en/home.php.
    Object.assign(page.props.translations, {
        levels: {
            status: { locked: 'Locked', passed: 'Passed with :score%' },
        },
    });
    Object.assign(page.props.translations.home, {
        examNotice: {
            lessons_pending:
                '{1} The :level exam unlocks after :count more lesson|[2,*] The :level exam unlocks after :count more lessons',
            accuracy_low:
                'Reach 80% in :level practice to unlock the exam (now :accuracy%)',
            ready: 'The :level exam is ready',
        },
    });
});

function level(overrides: Partial<HomeLevel>): HomeLevel {
    return {
        key: 'a2',
        code: 'A2',
        title: 'Elementary',
        percentage: 0,
        state: 'not_started',
        access: { status: 'available', score: null },
        ...overrides,
    };
}

function notice(overrides: Partial<HomeExamNotice>): HomeExamNotice {
    return {
        levelCode: 'A1',
        reason: 'ready',
        remaining: null,
        accuracy: null,
        ...overrides,
    };
}

const levels: HomeLevel[] = [
    {
        key: 'a1',
        code: 'A1',
        title: 'Beginner',
        percentage: 100,
        state: 'completed',
        access: { status: 'available', score: null },
    },
    {
        key: 'a2',
        code: 'A2',
        title: 'Elementary',
        percentage: 45,
        state: 'in_progress',
        access: { status: 'available', score: null },
    },
    {
        key: 'b1',
        code: 'B1',
        title: 'Intermediate',
        percentage: 0,
        state: 'not_started',
        access: { status: 'available', score: null },
    },
    {
        key: 'b2',
        code: 'B2',
        title: 'Upper intermediate',
        percentage: null,
        state: 'coming_soon',
        access: { status: 'available', score: null },
    },
];

describe('LevelPath', () => {
    it('lists every level in order with its state', () => {
        render(<LevelPath levels={levels} />);

        const items = screen.getAllByRole('listitem');

        expect(items).toHaveLength(4);
        expect(items[0]).toHaveTextContent('A1');
        expect(items[0]).toHaveTextContent('Completed, 100%');
        expect(items[1]).toHaveTextContent('In progress, 45%');
        expect(items[2]).toHaveTextContent('Not started');
        expect(items[3]).toHaveTextContent('Coming soon');
    });

    it('exposes a progress bar named after the level for levels with lessons', () => {
        render(<LevelPath levels={levels} />);

        const bar = screen.getByRole('progressbar', { name: 'A2' });

        expect(bar).toHaveAttribute('aria-valuenow', '45');
        expect(bar).toHaveAttribute('aria-valuemin', '0');
        expect(bar).toHaveAttribute('aria-valuemax', '100');
        expect(screen.getAllByRole('progressbar')).toHaveLength(3);
    });

    it('shows coming-soon levels dimmed, without a bar or a percentage', () => {
        render(<LevelPath levels={levels} />);

        const soon = screen.getAllByRole('listitem')[3];

        expect(within(soon).queryByRole('progressbar')).toBeNull();
        expect(soon.textContent).not.toMatch(/\d%/);
    });

    it('lets coming soon win over locked', () => {
        render(
            <LevelPath
                levels={[
                    level({
                        state: 'coming_soon',
                        percentage: null,
                        access: { status: 'locked', score: null },
                    }),
                ]}
            />,
        );

        const item = screen.getByRole('listitem');

        expect(item).toHaveTextContent('Coming soon');
        expect(item).not.toHaveTextContent('Locked');
    });

    it('shows a locked level with a lock, dimmed and without a percentage', () => {
        render(
            <LevelPath
                levels={[
                    level({
                        state: 'in_progress',
                        percentage: 40,
                        access: { status: 'locked', score: null },
                    }),
                ]}
            />,
        );

        const item = screen.getByRole('listitem');

        expect(item).toHaveTextContent('Locked');
        expect(item).toHaveAttribute('data-access', 'locked');
        expect(item.querySelector('svg.lucide-lock')).not.toBeNull();
        expect(within(item).queryByRole('progressbar')).toBeNull();
        expect(item.textContent).not.toMatch(/\d%/);
        expect(within(item).getByText('A2')).toHaveClass('text-ink-subtle');
    });

    it('shows a passed level with its score in the success colour', () => {
        render(
            <LevelPath
                levels={[
                    level({
                        code: 'A1',
                        key: 'a1',
                        state: 'completed',
                        percentage: 100,
                        access: { status: 'passed', score: 86 },
                    }),
                ]}
            />,
        );

        const caption = screen.getByText('Passed with 86%');

        expect(caption).toHaveClass('text-success-text');
        expect(screen.getByRole('progressbar', { name: 'A1' })).toHaveAttribute(
            'aria-valuetext',
            'Completed, 100%',
        );
    });

    it('renders no notice when there is none', () => {
        render(<LevelPath levels={levels} notice={null} />);

        expect(screen.queryByText(/exam/)).toBeNull();
    });

    it.each([
        [
            notice({ reason: 'lessons_pending', remaining: 3 }),
            'The A1 exam unlocks after 3 more lessons',
        ],
        [
            notice({ reason: 'lessons_pending', remaining: 1 }),
            'The A1 exam unlocks after 1 more lesson',
        ],
        [
            notice({ reason: 'accuracy_low', accuracy: 72 }),
            'Reach 80% in A1 practice to unlock the exam (now 72%)',
        ],
        [notice({ reason: 'ready' }), 'The A1 exam is ready'],
    ])('renders the %o notice under the track', (examNotice, text) => {
        render(<LevelPath levels={levels} notice={examNotice} />);

        const line = screen.getByText(text);
        const section = screen.getByRole('region', { name: 'Level path' });

        expect(section).toContainElement(line);
        expect(
            screen.getByRole('list').compareDocumentPosition(line) &
                Node.DOCUMENT_POSITION_FOLLOWING,
        ).toBeTruthy();
    });
});
