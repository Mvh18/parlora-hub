import { render, screen } from '@testing-library/react';
import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';
import Home from '@/pages/home';
import { page } from '@/test/inertia';
import type { HomeProps } from '@/types';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

const empty: HomeProps = {
    continueLesson: null,
    currentUnit: null,
    levels: [],
    examNotice: null,
};

const studying: HomeProps = {
    continueLesson: {
        key: 'a1.u05.l01',
        title: 'Free-time verbs',
        type: 'vocabulary',
        status: 'in_progress',
        unit: { position: 5, title: 'Free time' },
        level: { code: 'A1' },
        exercises: { answered: 0, total: 12 },
    },
    currentUnit: { position: 5, title: 'Free time', levelCode: 'A1' },
    levels: [
        {
            key: 'a1',
            code: 'A1',
            title: 'Beginner',
            percentage: 40,
            state: 'in_progress',
            access: { status: 'available', score: null },
        },
        {
            key: 'a2',
            code: 'A2',
            title: 'Elementary',
            percentage: null,
            state: 'coming_soon',
            access: { status: 'locked', score: null },
        },
    ],
    examNotice: null,
};

describe('Home', () => {
    beforeEach(() => {
        vi.useFakeTimers({ toFake: ['Date'] });
        vi.setSystemTime(new Date(2026, 0, 15, 15, 0));
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('greets the learner by first name for the local time of day', () => {
        render(<Home {...empty} />);

        expect(
            screen.getByRole('heading', {
                level: 1,
                name: 'Good afternoon, Alex',
            }),
        ).toBeInTheDocument();
    });

    it('says good morning before noon', () => {
        vi.setSystemTime(new Date(2026, 0, 15, 8, 0));

        render(<Home {...empty} />);

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent(
            'Good morning, Alex',
        );
    });

    it('shows the empty state and no widgets when no lessons exist', () => {
        const { container } = render(<Home {...empty} />);

        expect(
            screen.getByRole('region', {
                name: 'Your lessons are on their way',
            }),
        ).toBeInTheDocument();
        expect(screen.queryByRole('progressbar')).toBeNull();
        expect(screen.queryByRole('link')).toBeNull();
        expect(container.textContent).not.toMatch(/\d/);
        expect(container.textContent).not.toMatch(/level|streak|minutes/i);
    });

    it('names the current unit and offers to continue it', () => {
        render(<Home {...studying} />);

        expect(
            screen.getByText("You're on unit 5 of A1 · Free time"),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('link', { name: 'Continue: Free-time verbs' }),
        ).toHaveAttribute('href', '/lessons/a1.u05.l01');
        expect(
            screen.queryByRole('region', {
                name: 'Your lessons are on their way',
            }),
        ).toBeNull();
    });

    it('offers Start to a learner with no progress', () => {
        render(
            <Home
                {...studying}
                continueLesson={{
                    ...studying.continueLesson!,
                    status: 'not_started',
                }}
            />,
        );

        expect(
            screen.getByRole('link', { name: 'Start: Free-time verbs' }),
        ).toBeInTheDocument();
    });

    it('shows the level path with states and percentages', () => {
        render(<Home {...studying} />);

        expect(screen.getByRole('progressbar', { name: 'A1' })).toHaveAttribute(
            'aria-valuenow',
            '40',
        );
        expect(screen.getByText('In progress, 40%')).toBeInTheDocument();
        expect(screen.getByText('Coming soon')).toBeInTheDocument();
    });

    it('says everything is done when no lesson is left', () => {
        render(<Home {...studying} continueLesson={null} currentUnit={null} />);

        expect(
            screen.getByText(
                'You have completed every lesson available so far.',
            ),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('link', { name: 'Browse lessons' }),
        ).toBeInTheDocument();
    });

    it.each([
        ['not_started', 'You have completed every lesson open to you'],
        ['coming_soon', 'You have completed every lesson'],
    ] as const)(
        'tells a locked level with lessons from one without (%s)',
        (state, title) => {
            // The badge line from lang/en/levels.php.
            Object.assign(page.props.translations, {
                levels: { status: { locked: 'Locked' } },
            });
            const [a1, a2] = studying.levels;

            render(
                <Home
                    {...studying}
                    continueLesson={null}
                    currentUnit={null}
                    levels={[
                        { ...a1, percentage: 100, state: 'completed' },
                        { ...a2, state },
                    ]}
                />,
            );

            expect(
                screen.getByRole('heading', { name: title }),
            ).toBeInTheDocument();
        },
    );

    it('shows no figures from later phases', () => {
        const { container } = render(<Home {...studying} />);

        expect(container.textContent).not.toMatch(
            /streak|review|mistake|exam|minutes/i,
        );
    });

    it('passes the exam notice to the level path', () => {
        Object.assign(page.props.translations.home, {
            examNotice: {
                lessons_pending:
                    '{1} The :level exam unlocks after :count more lesson|[2,*] The :level exam unlocks after :count more lessons',
                accuracy_low:
                    'Reach 80% in :level practice to unlock the exam (now :accuracy%)',
                ready: 'The :level exam is ready',
            },
        });

        render(
            <Home
                {...studying}
                examNotice={{
                    levelCode: 'A1',
                    reason: 'lessons_pending',
                    remaining: 3,
                    accuracy: null,
                }}
            />,
        );

        expect(
            screen.getByText('The A1 exam unlocks after 3 more lessons'),
        ).toBeInTheDocument();
    });
});
