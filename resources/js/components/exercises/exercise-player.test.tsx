import { act, fireEvent, render, screen, within } from '@testing-library/react';
import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';
import {
    ExercisePlayer,
    firstOpen,
} from '@/components/exercises/exercise-player';
import {
    assessmentStep,
    dictation,
    fillGap,
    graded,
    multipleChoice,
    practiceProps,
    transformation,
    speaking,
    writing,
} from '@/test/exercises';
import { installRecorder } from '@/test/recorder';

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
    attempt.selfAssess.mockReset();
    attempt.resume.mockReset();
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

describe('self-assessment', () => {
    const pending = {
        status: 'awaiting_self_assessment' as const,
        score: null,
        isCorrect: null,
        attemptId: 8,
    };

    const score = (criterion: string, points: string) =>
        click(
            within(screen.getByRole('group', { name: criterion })).getByRole(
                'radio',
                { name: points },
            ),
        );

    async function scoreAll() {
        await score('I answered the whole task.', '4');
        await score('My verbs are right.', '3');
        await score('My text is in order.', '1');
        await score('I used capital letters.', '1');
    }

    async function sendText() {
        attempt.submit.mockResolvedValue({ ok: true, value: assessmentStep() });
        await type(
            screen.getByRole('textbox', { name: 'Your text' }),
            'I am Ana.',
        );
        await click(screen.getByRole('button', { name: 'Check' }));
    }

    async function resumePending() {
        render(
            <ExercisePlayer
                {...practiceProps({
                    exercises: [multipleChoice(), writing()],
                    results: { 'a1.u01.l01.e07': pending },
                })}
            />,
        );
        await click(
            screen.getByRole('button', { name: 'Exercise 2: score pending' }),
        );
    }

    it('scores a text: every criterion once, then the saved state', async () => {
        attempt.selfAssess.mockResolvedValue({
            ok: true,
            value: {
                attempt: {
                    id: 8,
                    status: 'self_assessed',
                    score: 90,
                    is_correct: null,
                },
                criteria: {},
            },
        });
        render(
            <ExercisePlayer {...practiceProps({ exercises: [writing()] })} />,
        );

        await sendText();

        expect(attempt.submit).toHaveBeenCalledWith(
            expect.objectContaining({ type: 'writing' }),
            { text: 'I am Ana.' },
        );
        expect(
            screen.getByRole('heading', { name: 'Score your answer' }),
        ).toHaveFocus();
        expect(
            screen.getByRole('region', { name: 'Your answer' }),
        ).toHaveTextContent('I am Ana.');
        expect(
            screen.getByRole('button', { name: 'Exercise 1: score pending' }),
        ).toBeInTheDocument();
        const save = screen.getByRole('button', { name: 'Save score' });
        expect(save).toBeDisabled();

        await scoreAll();
        await click(save);

        expect(attempt.selfAssess).toHaveBeenCalledTimes(1);
        expect(attempt.selfAssess).toHaveBeenCalledWith(8, {
            content: 4,
            grammar: 3,
            organization: 1,
            mechanics: 1,
        });
        expect(
            screen.getByRole('heading', { name: 'Score saved' }),
        ).toHaveFocus();
        expect(
            screen.getByText('9 of 10', { selector: 'strong' }),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('button', {
                name: 'Exercise 1: self-assessed, 90%',
            }),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('button', { name: 'See summary' }),
        ).toBeInTheDocument();
    });

    it('resumes a pending score when its exercise opens', async () => {
        attempt.resume.mockResolvedValue({ ok: true, value: assessmentStep() });

        await resumePending();

        expect(attempt.resume).toHaveBeenCalledTimes(1);
        expect(attempt.resume).toHaveBeenCalledWith(8);
        expect(
            screen.getByRole('region', { name: 'Model answer' }),
        ).toBeInTheDocument();
        expect(
            screen.queryByRole('textbox', { name: 'Your text' }),
        ).not.toBeInTheDocument();
        expect(prompt('Introduce yourself.')).toHaveFocus();
    });

    it('retries a pending score that failed to load', async () => {
        attempt.resume.mockResolvedValueOnce({
            ok: false,
            error: { kind: 'network' },
        });
        attempt.resume.mockResolvedValueOnce({
            ok: true,
            value: assessmentStep(),
        });

        await resumePending();

        expect(screen.getByRole('alert')).toHaveTextContent(
            "We couldn't load your pending score.",
        );

        await click(screen.getByRole('button', { name: 'Retry' }));

        expect(screen.queryByRole('alert')).not.toBeInTheDocument();
        expect(
            screen.getByRole('heading', { name: 'Score your answer' }),
        ).toBeInTheDocument();
    });

    it('leaves the score for later without a request', async () => {
        render(
            <ExercisePlayer
                {...practiceProps({ exercises: [writing(), fillGap()] })}
            />,
        );

        await sendText();
        await click(screen.getByRole('button', { name: 'Score later' }));

        expect(attempt.selfAssess).not.toHaveBeenCalled();
        expect(prompt('Complete with the verb be.')).toHaveFocus();
        expect(
            screen.getByRole('button', { name: 'Exercise 1: score pending' }),
        ).toBeInTheDocument();
    });

    it('keeps the points when saving fails and saves them on Retry', async () => {
        attempt.selfAssess.mockResolvedValue({
            ok: false,
            error: { kind: 'network' },
        });
        render(
            <ExercisePlayer {...practiceProps({ exercises: [writing()] })} />,
        );

        await sendText();
        await scoreAll();
        await click(screen.getByRole('button', { name: 'Save score' }));

        expect(screen.getByRole('alert')).toHaveTextContent(
            "We couldn't save your score.",
        );
        expect(
            screen.getByText('9 of 10', { selector: 'strong' }),
        ).toBeInTheDocument();

        await click(screen.getByRole('button', { name: 'Retry' }));

        expect(attempt.selfAssess).toHaveBeenCalledTimes(2);
        expect(attempt.submit).toHaveBeenCalledTimes(1);
    });

    it('treats a 409 on save as self-assessed, with no way to resend', async () => {
        attempt.selfAssess.mockResolvedValue({
            ok: false,
            error: { kind: 'conflict' },
        });
        render(
            <ExercisePlayer
                {...practiceProps({ exercises: [writing(), fillGap()] })}
            />,
        );

        await sendText();
        await scoreAll();
        await click(screen.getByRole('button', { name: 'Save score' }));

        expect(
            screen.getByRole('heading', {
                name: 'You already scored this answer',
            }),
        ).toHaveFocus();
        expect(screen.queryByRole('alert')).not.toBeInTheDocument();
        expect(
            screen.queryByRole('button', { name: 'Save score' }),
        ).not.toBeInTheDocument();
        expect(
            screen.getByRole('button', { name: 'Exercise 1: self-assessed' }),
        ).toBeInTheDocument();

        await click(screen.getByRole('button', { name: 'Continue' }));

        expect(prompt('Complete with the verb be.')).toHaveFocus();
    });

    it('opens an empty text on Try again after a 409 on resume', async () => {
        attempt.resume.mockResolvedValue({
            ok: false,
            error: { kind: 'conflict' },
        });

        await resumePending();
        await click(screen.getByRole('button', { name: 'Try again' }));

        expect(screen.getByRole('textbox', { name: 'Your text' })).toHaveValue(
            '',
        );
        expect(attempt.resume).toHaveBeenCalledTimes(1);
    });
});

describe('speaking', () => {
    let browser: ReturnType<typeof installRecorder>;

    beforeEach(() => {
        browser = installRecorder();
    });

    afterEach(() => vi.unstubAllGlobals());

    const button = (name: string) => screen.getByRole('button', { name });

    it('sends the recording and scores it against the model', async () => {
        attempt.submit.mockResolvedValue({ ok: true, value: assessmentStep() });
        const exercise = speaking();
        render(
            <ExercisePlayer {...practiceProps({ exercises: [exercise] })} />,
        );

        expect(button('Send recording')).toBeDisabled();

        await click(button('Start recording now'));
        await click(button('Stop recording'));
        await click(button('Send recording'));

        expect(attempt.submit).toHaveBeenCalledExactlyOnceWith(exercise, {
            audio: expect.any(Blob),
        });
        expect(
            screen.getByRole('heading', { name: 'Score your answer' }),
        ).toHaveFocus();
        expect(screen.getByLabelText('Your recording')).toHaveAttribute(
            'src',
            '/exercise-attempts/8/audio',
        );
    });

    it('keeps the recording when sending fails', async () => {
        attempt.submit.mockResolvedValue({
            ok: false,
            error: { kind: 'network' },
        });
        render(
            <ExercisePlayer {...practiceProps({ exercises: [speaking()] })} />,
        );

        await click(button('Start recording now'));
        await click(button('Stop recording'));
        await click(button('Send recording'));
        await click(button('Retry'));

        expect(attempt.submit).toHaveBeenCalledTimes(2);
        expect(screen.getByLabelText('Your recording')).toBeInTheDocument();
    });

    it('never sends a recording over the size limit', async () => {
        render(
            <ExercisePlayer
                {...practiceProps({
                    exercises: [speaking()],
                    learnerAudioMaxKb: 0,
                })}
            />,
        );

        await click(button('Start recording now'));
        await click(button('Stop recording'));

        expect(screen.getByRole('alert')).toHaveTextContent(
            'This recording is too large',
        );
        expect(button('Send recording')).toBeDisabled();
        expect(attempt.submit).not.toHaveBeenCalled();
    });

    it('turns the microphone off on Skip', async () => {
        render(
            <ExercisePlayer {...practiceProps({ exercises: [speaking()] })} />,
        );

        await click(button('Start recording now'));
        await click(button('Skip'));

        expect(browser.track.stop).toHaveBeenCalled();
        expect(attempt.submit).not.toHaveBeenCalled();
    });

    it('plays the stored recording of a pending score', async () => {
        attempt.resume.mockResolvedValue({ ok: true, value: assessmentStep() });
        render(
            <ExercisePlayer
                {...practiceProps({
                    exercises: [speaking()],
                    results: {
                        'a1.u01.l01.e08': {
                            status: 'awaiting_self_assessment',
                            score: null,
                            isCorrect: null,
                            attemptId: 8,
                        },
                    },
                })}
            />,
        );

        await click(button('Exercise 1: score pending'));

        expect(attempt.resume).toHaveBeenCalledWith(8);
        expect(screen.getByLabelText('Your recording')).toHaveAttribute(
            'src',
            '/exercise-attempts/8/audio',
        );
        expect(browser.getUserMedia).not.toHaveBeenCalled();
    });
});
