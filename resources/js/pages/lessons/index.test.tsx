import { render, screen, within } from '@testing-library/react';
import {
    afterEach,
    beforeAll,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';
import LessonsIndex from '@/pages/lessons/index';
import { page } from '@/test/inertia';
import type { CourseLevel, LessonsIndexProps } from '@/types';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

function props(overrides: Partial<LessonsIndexProps> = {}): LessonsIndexProps {
    return {
        levels: [
            {
                key: 'a1',
                code: 'A1',
                title: 'Beginner',
                percentage: 25,
                state: 'in_progress',
                locked: false,
                units: [
                    {
                        key: 'a1.u01',
                        position: 1,
                        title: 'Hello, world',
                        lessons: [
                            {
                                key: 'a1.u01.l01',
                                type: 'grammar',
                                title: 'The verb to be',
                                status: 'completed',
                            },
                            {
                                key: 'a1.u01.l02',
                                type: 'phrasal_verbs',
                                title: 'Greetings',
                                status: 'in_progress',
                            },
                            {
                                key: 'a1.u01.l03',
                                type: 'reading',
                                title: 'A new neighbour',
                                status: 'not_started',
                            },
                        ],
                    },
                    {
                        key: 'a1.u02',
                        position: 2,
                        title: 'Family',
                        lessons: [
                            {
                                key: 'a1.u02.l01',
                                type: 'listening',
                                title: 'My family',
                                status: 'not_started',
                            },
                        ],
                    },
                ],
            },
        ],
        comingSoon: [
            { key: 'a2', code: 'A2', title: 'Elementary' },
            { key: 'b1', code: 'B1', title: 'Intermediate' },
        ],
        continueUnit: 'a1.u02',
        ...overrides,
    };
}

describe('Lessons index', () => {
    beforeAll(() => {
        // jsdom has no layout, so it does not implement scrolling.
        if (!('scrollIntoView' in Element.prototype)) {
            Object.defineProperty(Element.prototype, 'scrollIntoView', {
                configurable: true,
                writable: true,
                value: () => {},
            });
        }
    });

    beforeEach(() => {
        // The badge line from lang/en/levels.php.
        Object.assign(page.props.translations, {
            levels: {
                status: { locked: 'Locked', passed: 'Passed with :score%' },
            },
        });
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('renders each level with its percentage and units in order', () => {
        render(<LessonsIndex {...props()} />);

        const level = screen.getByRole('region', { name: 'A1 · Beginner' });

        expect(within(level).getByText('25% complete')).toBeInTheDocument();
        expect(within(level).getByRole('progressbar')).toHaveAttribute(
            'aria-valuenow',
            '25',
        );

        const units = within(level).getAllByRole('heading', { level: 3 });

        expect(units.map((unit) => unit.textContent)).toEqual([
            'Unit 1Hello, world',
            'Unit 2Family',
        ]);
    });

    it('shows each lesson with its type and status', () => {
        render(<LessonsIndex {...props()} />);

        const rows = within(
            screen.getByRole('listitem', { name: /Hello, world/ }),
        ).getAllByRole('listitem');

        expect(rows).toHaveLength(3);
        expect(rows[0]).toHaveTextContent('The verb to be');
        expect(rows[0]).toHaveTextContent('Grammar');
        expect(rows[0]).toHaveTextContent('Completed');
        expect(rows[1]).toHaveTextContent('Phrasal verbs');
        expect(rows[1]).toHaveTextContent('In progress');
        expect(rows[2]).toHaveTextContent('Reading');
        expect(rows[2]).toHaveTextContent('Not started');
    });

    it('lists empty levels at the end as coming soon', () => {
        render(<LessonsIndex {...props()} />);

        const comingSoon = screen.getByRole('region', { name: 'Coming soon' });

        expect(
            within(comingSoon)
                .getAllByRole('listitem')
                .map((item) => item.textContent),
        ).toEqual(['A2 · Elementary', 'B1 · Intermediate']);
        expect(within(comingSoon).queryByRole('progressbar')).toBeNull();

        const regions = screen.getAllByRole('region');

        expect(regions.at(-1)).toBe(comingSoon);
    });

    it('scrolls to the unit of the lesson to continue', () => {
        const scrolled: string[] = [];

        vi.spyOn(Element.prototype, 'scrollIntoView').mockImplementation(
            function (this: Element) {
                scrolled.push(this.id);
            },
        );

        render(<LessonsIndex {...props()} />);

        expect(scrolled).toEqual(['unit-a1.u02']);
    });

    it('does not scroll when there is no lesson to continue', () => {
        const scroll = vi
            .spyOn(Element.prototype, 'scrollIntoView')
            .mockImplementation(() => {});

        render(<LessonsIndex {...props({ continueUnit: null })} />);

        expect(scroll).not.toHaveBeenCalled();
    });

    it('links every lesson row to its page by key', () => {
        render(<LessonsIndex {...props()} />);

        expect(
            screen.getByRole('link', { name: /The verb to be/ }),
        ).toHaveAttribute('href', '/lessons/a1.u01.l01');
        expect(screen.getByRole('link', { name: /My family/ })).toHaveAttribute(
            'href',
            '/lessons/a1.u02.l01',
        );
    });

    it('shows the empty state when no lessons exist', () => {
        render(
            <LessonsIndex
                {...props({ levels: [], comingSoon: [], continueUnit: null })}
            />,
        );

        expect(
            screen.getByRole('region', {
                name: 'Your lessons are on their way',
            }),
        ).toBeInTheDocument();
        expect(screen.queryByRole('progressbar')).toBeNull();
    });

    it('keeps every lesson row at least 44 px tall', () => {
        render(<LessonsIndex {...props()} />);

        for (const row of document.querySelectorAll('[data-status]')) {
            expect(row.className).toMatch(/\bmin-h-11\b/);
        }
    });

    it('shows a locked level under a Locked badge, with plain-text lessons and no status', () => {
        const open = props().levels[0];
        const locked: CourseLevel = {
            ...open,
            key: 'a2',
            code: 'A2',
            title: 'Elementary',
            percentage: 0,
            state: 'not_started',
            locked: true,
            units: [
                {
                    key: 'a2.u01',
                    position: 1,
                    title: 'Daily life',
                    lessons: [
                        {
                            key: 'a2.u01.l01',
                            type: 'grammar',
                            title: 'Past simple',
                            status: 'completed',
                        },
                    ],
                },
            ],
        };

        render(<LessonsIndex {...props({ levels: [open, locked] })} />);

        const region = screen.getByRole('region', { name: 'A2 · Elementary' });

        expect(within(region).getByText('Locked')).toBeInTheDocument();
        expect(within(region).getByText('Past simple')).toBeInTheDocument();
        expect(within(region).getByText('Grammar')).toBeInTheDocument();
        expect(within(region).queryByRole('link')).toBeNull();
        expect(within(region).queryByRole('progressbar')).toBeNull();
        expect(within(region).queryByText('Completed')).toBeNull();
        expect(region.textContent).not.toMatch(/% complete/);

        const unlocked = screen.getByRole('region', { name: 'A1 · Beginner' });

        expect(within(unlocked).queryByText('Locked')).toBeNull();
        expect(
            within(unlocked).getByRole('link', { name: /The verb to be/ }),
        ).toHaveAttribute('href', '/lessons/a1.u01.l01');
    });
});
