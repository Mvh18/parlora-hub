import { act, fireEvent, render, screen, within } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import {
    ExercisePlayer,
    firstOpen,
} from '@/components/exercises/exercise-player';
import {
    dictation,
    fillGap,
    graded,
    multipleChoice,
    practiceProps,
    transformation,
    speaking,
} from '@/test/exercises';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

const attempt = vi.hoisted(() => ({
    submit: vi.fn(),
    selfAssess: vi.fn(),
    resume: vi.fn(),
    processing: false,
}));

vi.mock('@/hooks/use-exercise-attempt', () => ({
    useExerciseAttempt: () => attempt,
}));

beforeEach(() => {
    attempt.submit.mockReset();
});

const click = (element: HTMLElement) =>
    act(async () => {
        fireEvent.click(element);
    });

const type = (element: HTMLElement, value: string) =>
    act(async () => {
        fireEvent.change(element, { target: { value } });
    });

const prompt = (name: string | RegExp) =>
    screen.getByRole('heading', { level: 2, name });

describe('opening', () => {
    it('opens at the first exercise without a result', () => {
        render(
            <ExercisePlayer
                {...practiceProps({
                    results: {
                        'a1.u01.l01.e01': {
                            status: 'graded',
                            score: 100,
                            isCorrect: true,
                        },
                    },
                })}
            />,
        );

        expect(prompt('Complete with the verb be.')).toBeInTheDocument();
        expect(screen.getByText('Exercise 2 of 3')).toBeInTheDocument();
    });

    it('opens the summary when every exercise has a result', () => {
        const result = {
            status: 'graded' as const,
            score: 100,
            isCorrect: true,
        };
        render(
            <ExercisePlayer
                {...practiceProps({
                    results: {
                        'a1.u01.l01.e01': result,
                        'a1.u01.l01.e02': result,
                        'a1.u01.l01.e03': result,
                    },
                })}
            />,
        );

        expect(
            screen.getByRole('heading', { name: 'Lesson summary' }),
        ).toBeInTheDocument();
    });

    it('finds the first open exercise', () => {
        const props = practiceProps();

        expect(firstOpen(props.exercises, {})).toBe(0);
        expect(
            firstOpen(props.exercises, {
                'a1.u01.l01.e01': {
                    status: 'graded',
                    score: 0,
                    isCorrect: false,
                },
            }),
        ).toBe(1);
    });

    it('names each segment by its last result and marks the current one', () => {
        render(
            <ExercisePlayer
                {...practiceProps({
                    results: {
                        'a1.u01.l01.e01': {
                            status: 'graded',
                            score: 67,
                            isCorrect: false,
                        },
                    },
                })}
            />,
        );

        const segments = within(
            screen.getByRole('navigation', { name: 'Exercises' }),
        ).getAllByRole('button');

        expect(
            segments.map((segment) => segment.getAttribute('aria-label')),
        ).toEqual([
            'Exercise 1: partly right, 67%',
            'Exercise 2: not answered',
            'Exercise 3: not answered',
        ]);
        expect(segments[1]).toHaveAttribute('aria-current', 'step');
    });

    it('opens an answered exercise empty with its last try', async () => {
        render(
            <ExercisePlayer
                {...practiceProps({
                    results: {
                        'a1.u01.l01.e01': {
                            status: 'graded',
                            score: 67,
                            isCorrect: false,
                        },
                    },
                })}
            />,
        );

        await click(
            screen.getByRole('button', {
                name: 'Exercise 1: partly right, 67%',
            }),
        );

        expect(screen.getByText('Last try: 67%')).toBeInTheDocument();
        expect(screen.getByRole('radio', { name: 'am' })).not.toBeChecked();
    });

    it('mounts only the current exercise', () => {
        render(<ExercisePlayer {...practiceProps()} />);

        expect(screen.getAllByRole('heading', { level: 2 })).toHaveLength(1);
        expect(
            screen.queryByText('Complete with the verb be.'),
        ).not.toBeInTheDocument();
    });
});

describe('answering', () => {
    it('keeps Check disabled until every gap is filled', async () => {
        render(
            <ExercisePlayer {...practiceProps({ exercises: [fillGap()] })} />,
        );

        const check = screen.getByRole('button', { name: 'Check' });
        await type(screen.getByRole('textbox', { name: 'Gap 1 of 3' }), 'is');
        await type(screen.getByRole('textbox', { name: 'Gap 2 of 3' }), 'am');

        expect(check).toBeDisabled();

        await type(screen.getByRole('textbox', { name: 'Gap 3 of 3' }), 'are');

        expect(check).toBeEnabled();
    });

    it('skips without a request and focuses the next prompt', async () => {
        render(<ExercisePlayer {...practiceProps()} />);

        await click(screen.getByRole('button', { name: 'Skip' }));

        expect(attempt.submit).not.toHaveBeenCalled();
        expect(prompt('Complete with the verb be.')).toHaveFocus();
    });

    it('checks, shows feedback, announces it and focuses its title', async () => {
        attempt.submit.mockResolvedValue({
            ok: true,
            value: graded(100, {
                items: [{ id: 'a', correct: true, expected: 'a' }],
            }),
        });
        render(<ExercisePlayer {...practiceProps()} />);

        await click(screen.getByRole('radio', { name: 'am' }));
        await click(screen.getByRole('button', { name: 'Check' }));

        expect(attempt.submit).toHaveBeenCalledWith(
            expect.objectContaining({ key: 'a1.u01.l01.e01' }),
            { selected: ['a'] },
        );
        const title = screen.getByRole('heading', { name: 'Correct!' });
        expect(title).toHaveFocus();
        expect(
            document.querySelector('[aria-live="polite"].sr-only'),
        ).toHaveTextContent('Correct!');
        expect(
            screen.getByRole('button', { name: 'Exercise 1: right' }),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('button', { name: 'Try again' }),
        ).toBeInTheDocument();
    });

    it('continues to the next exercise, and Try again starts the same one fresh', async () => {
        attempt.submit.mockResolvedValue({ ok: true, value: graded(0) });
        render(<ExercisePlayer {...practiceProps()} />);

        await click(screen.getByRole('radio', { name: 'is' }));
        await click(screen.getByRole('button', { name: 'Check' }));
        await click(screen.getByRole('button', { name: 'Try again' }));

        expect(screen.getByRole('radio', { name: 'is' })).not.toBeChecked();
        expect(screen.getByText('Last try: 0%')).toBeInTheDocument();

        await click(screen.getByRole('radio', { name: 'am' }));
        await click(screen.getByRole('button', { name: 'Check' }));
        await click(screen.getByRole('button', { name: 'Continue' }));

        expect(prompt('Complete with the verb be.')).toHaveFocus();
    });

    it('offers the summary after the last exercise', async () => {
        attempt.submit.mockResolvedValue({ ok: true, value: graded(100) });
        render(
            <ExercisePlayer
                {...practiceProps({ exercises: [transformation()] })}
            />,
        );

        await type(
            screen.getByRole('textbox', { name: 'Your sentence' }),
            "I aren't from Lima",
        );
        await click(screen.getByRole('button', { name: 'Check' }));
        await click(screen.getByRole('button', { name: 'See summary' }));

        expect(
            screen.getByRole('heading', { name: 'Lesson summary' }),
        ).toHaveFocus();
    });

    it('shows the coming-soon state with Skip for a type without its component', () => {
        render(
            <ExercisePlayer {...practiceProps({ exercises: [speaking()] })} />,
        );

        expect(
            screen.getByText('This kind of exercise is coming soon'),
        ).toBeInTheDocument();
        expect(
            screen.queryByRole('button', { name: 'Check' }),
        ).not.toBeInTheDocument();
        expect(
            screen.getByRole('button', { name: 'Skip' }),
        ).toBeInTheDocument();
    });

    it('lets a dictation without audio be skipped only', () => {
        render(
            <ExercisePlayer {...practiceProps({ exercises: [dictation()] })} />,
        );

        expect(
            screen.getByText("Audio isn't available yet"),
        ).toBeInTheDocument();
        expect(
            screen.queryByRole('button', { name: 'Check' }),
        ).not.toBeInTheDocument();
    });
});

describe('errors', () => {
    async function answerAndCheck() {
        await click(screen.getByRole('radio', { name: 'am' }));
        await click(screen.getByRole('button', { name: 'Check' }));
    }

    it('replaces the card with the locked state on 403', async () => {
        attempt.submit.mockResolvedValue({
            ok: false,
            error: { kind: 'locked' },
        });
        render(<ExercisePlayer {...practiceProps()} />);

        await answerAndCheck();

        expect(
            screen.getByRole('heading', { name: 'This level is locked' }),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('link', { name: 'Back to Practice' }),
        ).toHaveAttribute('href', '/practice');
        expect(
            screen.queryByRole('heading', { name: 'Correct!' }),
        ).not.toBeInTheDocument();
    });

    it('names the wait on 429, keeps the answer and does not retry', async () => {
        attempt.submit.mockResolvedValue({
            ok: false,
            error: { kind: 'rate_limited', retryAfter: 20 },
        });
        render(<ExercisePlayer {...practiceProps()} />);

        await answerAndCheck();

        expect(screen.getByRole('alert')).toHaveTextContent(
            "You're answering very fast. Try again in 20 seconds.",
        );
        expect(screen.getByRole('radio', { name: 'am' })).toBeChecked();
        expect(attempt.submit).toHaveBeenCalledTimes(1);
    });

    it('offers Retry on a network failure and keeps the answer', async () => {
        attempt.submit.mockResolvedValueOnce({
            ok: false,
            error: { kind: 'network' },
        });
        attempt.submit.mockResolvedValueOnce({ ok: true, value: graded(100) });
        render(<ExercisePlayer {...practiceProps()} />);

        await answerAndCheck();

        expect(screen.getByRole('alert')).toHaveTextContent(
            "We couldn't check your answer.",
        );
        expect(screen.getByRole('radio', { name: 'am' })).toBeChecked();

        await click(screen.getByRole('button', { name: 'Retry' }));

        expect(attempt.submit).toHaveBeenCalledTimes(2);
        expect(
            screen.getByRole('heading', { name: 'Correct!' }),
        ).toBeInTheDocument();
    });

    it("shows the server's message on 422", async () => {
        attempt.submit.mockResolvedValue({
            ok: false,
            error: {
                kind: 'invalid',
                errors: { selected: 'Choose one of the options.' },
            },
        });
        render(<ExercisePlayer {...practiceProps()} />);

        await answerAndCheck();

        expect(screen.getByRole('alert')).toHaveTextContent(
            'Choose one of the options.',
        );
    });
});

describe('exercise list', () => {
    it('opens any exercise from its segment', async () => {
        render(
            <ExercisePlayer
                {...practiceProps({ exercises: [multipleChoice(), fillGap()] })}
            />,
        );

        await click(
            screen.getByRole('button', { name: 'Exercise 2: not answered' }),
        );

        expect(prompt('Complete with the verb be.')).toHaveFocus();
    });
});
