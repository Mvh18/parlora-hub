import { render, screen, within } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import PracticeIndex from '@/pages/practice/index';
import { page } from '@/test/inertia';
import type { PracticeIndexProps, PracticeLesson } from '@/types';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

function lesson(overrides: Partial<PracticeLesson> = {}): PracticeLesson {
    return {
        key: 'a1.u01.l01',
        title: 'I am, you are: the verb be',
        type: 'grammar',
        exercises: { answered: 0, total: 12 },
        accuracy: null,
        action: 'start',
        ...overrides,
    };
}

function props(
    overrides: Partial<PracticeIndexProps> = {},
): PracticeIndexProps {
    return {
        continueLesson: {
            key: 'a1.u01.l02',
            title: 'Greetings, numbers and countries',
            type: 'vocabulary',
            unit: { position: 1, title: 'Hello!' },
            level: { code: 'A1' },
            exercises: { answered: 5, total: 12 },
        },
        levels: [
            {
                key: 'a1',
                code: 'A1',
                title: 'Beginner',
                locked: false,
                accuracy: 64,
                units: [
                    {
                        key: 'a1.u01',
                        position: 1,
                        title: 'Hello!',
                        lessons: [
                            lesson({
                                exercises: { answered: 12, total: 12 },
                                accuracy: 83,
                                action: 'again',
                            }),
                            lesson({
                                key: 'a1.u01.l02',
                                title: 'Greetings, numbers and countries',
                                type: 'vocabulary',
                                exercises: { answered: 5, total: 12 },
                                accuracy: 75,
                                action: 'continue',
                            }),
                            lesson({
                                key: 'a1.u01.l03',
                                title: 'Meet the new class',
                                type: 'reading',
                            }),
                        ],
                    },
                    {
                        key: 'a1.u02',
                        position: 2,
                        title: 'Family',
                        lessons: [
                            lesson({
                                key: 'a1.u02.l01',
                                title: 'My family',
                                exercises: { answered: 0, total: 0 },
                                action: null,
                            }),
                        ],
                    },
                ],
            },
        ],
        ...overrides,
    };
}

describe('Practice index', () => {
    beforeEach(() => {
        // The badge line from lang/en/levels.php.
        Object.assign(page.props.translations, {
            levels: { status: { locked: 'Locked' } },
        });
    });

    it('offers to continue the next lesson with its exercise count', () => {
        render(<PracticeIndex {...props()} />);

        const card = screen.getByRole('region', {
            name: 'Greetings, numbers and countries',
        });

        expect(
            within(card).getByText('Continue where you left off'),
        ).toBeInTheDocument();
        expect(
            within(card).getByText('Unit 1 of A1 · Vocabulary'),
        ).toBeInTheDocument();
        expect(
            within(card).getByRole('progressbar', {
                name: '5 of 12 exercises completed',
            }),
        ).toHaveAttribute('aria-valuenow', '5');

        const link = within(card).getByRole('link', {
            name: 'Continue practice: Greetings, numbers and countries',
        });

        expect(link).toHaveTextContent('Continue practice');
        expect(link).toHaveAttribute('href', '/lessons/a1.u01.l02/practice');
    });

    it('lists each level with its practice accuracy and units in order', () => {
        render(<PracticeIndex {...props()} />);

        const level = screen.getByRole('region', { name: 'A1 · Beginner' });

        expect(
            within(level).getByText('A1 practice accuracy: 64%'),
        ).toBeInTheDocument();
        expect(
            within(level)
                .getAllByRole('heading', { level: 3 })
                .map((heading) => heading.textContent),
        ).toEqual(['Unit 1Hello!', 'Unit 2Family']);
    });

    it('shows each lesson with its count, accuracy and action', () => {
        render(<PracticeIndex {...props()} />);

        const unit = screen.getByRole('listitem', { name: /Hello!/ });
        const cards = within(unit).getAllByRole('listitem');

        expect(cards).toHaveLength(3);

        expect(cards[0]).toHaveTextContent('12 of 12 completed · 83% right');
        expect(
            within(cards[0]).getByRole('link', {
                name: 'Practice again: I am, you are: the verb be',
            }),
        ).toHaveAttribute('href', '/lessons/a1.u01.l01/practice');

        expect(cards[1]).toHaveTextContent('5 of 12 completed · 75% right');
        expect(within(cards[1]).getByRole('link')).toHaveTextContent(
            'Continue',
        );

        expect(cards[2]).toHaveTextContent('0 of 12 completed');
        expect(cards[2]).not.toHaveTextContent('right');
        expect(within(cards[2]).getByRole('link')).toHaveTextContent('Start');
    });

    it('labels each lesson bar with its count', () => {
        render(<PracticeIndex {...props()} />);

        const unit = screen.getByRole('listitem', { name: /Hello!/ });

        expect(
            within(unit)
                .getAllByRole('progressbar')
                .map((bar) => bar.getAttribute('aria-valuenow')),
        ).toEqual(['12', '5', '0']);
        expect(
            within(unit).getByRole('progressbar', {
                name: '5 of 12 completed',
            }),
        ).toBeInTheDocument();
    });

    it('says when a lesson has no exercises and offers no action', () => {
        render(<PracticeIndex {...props()} />);

        const unit = screen.getByRole('listitem', { name: /Family/ });

        expect(within(unit).getByText('No exercises yet')).toBeInTheDocument();
        expect(within(unit).queryByRole('link')).toBeNull();
        expect(within(unit).queryByRole('progressbar')).toBeNull();
    });

    it('hides the level accuracy when the level has nothing to grade', () => {
        const [level] = props().levels;

        render(
            <PracticeIndex
                {...props({ levels: [{ ...level, accuracy: null }] })}
            />,
        );

        expect(screen.queryByText(/practice accuracy/)).toBeNull();
    });

    it('shows a locked level as one Locked row without links', () => {
        const [open] = props().levels;

        render(
            <PracticeIndex
                {...props({
                    continueLesson: null,
                    levels: [
                        open,
                        {
                            key: 'a2',
                            code: 'A2',
                            title: 'Elementary',
                            locked: true,
                            accuracy: null,
                            units: [],
                        },
                    ],
                })}
            />,
        );

        const row = screen.getByRole('region', { name: 'A2 · Elementary' });

        expect(within(row).getByText('Locked')).toBeInTheDocument();
        expect(within(row).queryByRole('link')).toBeNull();
        expect(within(row).queryByRole('list')).toBeNull();
        expect(
            within(
                screen.getByRole('region', { name: 'A1 · Beginner' }),
            ).queryByText('Locked'),
        ).toBeNull();
    });

    it('has no continue card when there is nothing to continue', () => {
        render(<PracticeIndex {...props({ continueLesson: null })} />);

        expect(screen.queryByText('Continue where you left off')).toBeNull();
        expect(
            screen.getByRole('region', { name: 'A1 · Beginner' }),
        ).toBeInTheDocument();
    });

    it('shows the empty state without lessons', () => {
        render(<PracticeIndex continueLesson={null} levels={[]} />);

        expect(
            screen.getByRole('heading', { name: 'Practice is on its way' }),
        ).toBeInTheDocument();
        expect(screen.queryByRole('link')).toBeNull();
    });

    it('gives every action at least 44 px', () => {
        render(<PracticeIndex {...props()} />);

        for (const link of screen.getAllByRole('link')) {
            // h-11 = 44 px, h-12 = 48 px.
            expect(link.className).toMatch(/\bh-1[12]\b/);
        }
    });
});
