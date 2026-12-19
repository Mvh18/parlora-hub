import { fireEvent, render, screen } from '@testing-library/react';
import { createRef } from 'react';
import { beforeAll, describe, expect, it, vi } from 'vite-plus/test';
import {
    expectedAnswer,
    FeedbackPanel,
    feedbackTone,
} from '@/components/exercises/feedback-panel';
import {
    EXAM_THRESHOLD,
    LessonSummary,
} from '@/components/exercises/lesson-summary';
import { PassagePanel } from '@/components/exercises/passage-panel';
import {
    fillGap,
    graded,
    multipleChoice,
    practiceProps,
} from '@/test/exercises';
import { router } from '@/test/inertia';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

// The Markdown renderer is lazy-loaded: load it once so a cold import does
// not outlast findBy's one-second wait.
beforeAll(async () => {
    await import('@/components/markdown-content');
}, 60_000);

describe('feedback', () => {
    it('picks the tone from the score', () => {
        expect(feedbackTone(100)).toBe('correct');
        expect(feedbackTone(50)).toBe('partial');
        expect(feedbackTone(0)).toBe('wrong');
    });

    it('shows the score, the expected answer and the explanation', async () => {
        render(
            <FeedbackPanel
                exercise={fillGap()}
                titleId="t"
                titleRef={createRef()}
                result={graded(67, {
                    items: [
                        { id: 'g1', correct: true, expected: 'is' },
                        { id: 'g2', correct: false, expected: 'am' },
                        { id: 'g3', correct: true, expected: 'are' },
                    ],
                    expected: { answers: { g1: 'is', g2: 'am', g3: 'are' } },
                    explanation: 'Use **am** with I.',
                })}
            />,
        );

        expect(
            screen.getByRole('heading', { name: 'Almost there' }),
        ).toHaveAttribute('tabindex', '-1');
        expect(screen.getByText('2 of 3 · 67%')).toBeInTheDocument();
        expect(screen.getByText('Expected answer')).toBeInTheDocument();
        expect(
            screen.getByText(
                'She is a teacher. I am a student. We are friends.',
            ),
        ).toBeInTheDocument();
        expect(
            await screen.findByText('am', { selector: 'strong' }),
        ).toBeInTheDocument();
    });

    it('hides the expected answer when right', () => {
        render(
            <FeedbackPanel
                exercise={multipleChoice()}
                titleId="t"
                titleRef={createRef()}
                result={graded(100, { expected: { selected: ['a'] } })}
            />,
        );

        expect(
            screen.getByRole('heading', { name: 'Correct!' }),
        ).toBeInTheDocument();
        expect(screen.queryByText('Expected answer')).not.toBeInTheDocument();
    });

    it('names options by their text', () => {
        expect(
            expectedAnswer(multipleChoice(), { selected: ['a', 'c'] }),
        ).toEqual(['am', 'are']);
    });
});

describe('passages', () => {
    it('shows a reading passage in a disclosure, open on wide screens', async () => {
        render(
            <PassagePanel
                passage={{
                    title: 'At the café',
                    kind: 'reading',
                    body: 'Tom **orders** tea.',
                    audioUrl: null,
                }}
            />,
        );

        const details = screen
            .getByText('Reading: At the café')
            .closest('details')!;
        expect(details).toHaveAttribute('open');
        expect(await screen.findByText('orders')).toBeInTheDocument();

        fireEvent.click(screen.getByText('Reading: At the café'));
        details.open = false;
        fireEvent(details, new Event('toggle'));

        expect(details).not.toHaveAttribute('open');
    });

    it('plays a listening passage and never shows its text', () => {
        render(
            <PassagePanel
                passage={{
                    title: 'Station',
                    kind: 'listening',
                    body: null,
                    audioUrl: '/passages/p1/audio',
                }}
            />,
        );

        expect(screen.getByLabelText('Audio: Station')).toHaveAttribute(
            'preload',
            'none',
        );
    });

    it('says when a listening passage has no audio yet', () => {
        render(
            <PassagePanel
                passage={{
                    title: 'Station',
                    kind: 'listening',
                    body: null,
                    audioUrl: null,
                }}
            />,
        );

        expect(screen.getByText('Audio coming soon')).toBeInTheDocument();
    });
});

describe('summary', () => {
    const renderSummary = (
        overrides: Parameters<typeof practiceProps>[0] = {},
        onTryAgain = vi.fn(),
    ) => {
        const props = practiceProps(overrides);
        render(
            <LessonSummary
                {...props}
                onTryAgain={onTryAgain}
                titleRef={createRef()}
            />,
        );

        return onTryAgain;
    };

    it('shows lesson and level accuracy against the exam threshold', () => {
        renderSummary({
            results: {
                'a1.u01.l01.e01': {
                    status: 'graded',
                    score: 100,
                    isCorrect: true,
                },
                'a1.u01.l01.e02': {
                    status: 'graded',
                    score: 67,
                    isCorrect: false,
                },
            },
        });

        expect(screen.getByText('33%')).toBeInTheDocument();
        expect(screen.getByText('2 of 3 answered')).toBeInTheDocument();
        expect(screen.getByText('40%')).toBeInTheDocument();
        expect(
            screen.getByText(`The A1 exam needs ${EXAM_THRESHOLD}%.`),
        ).toBeInTheDocument();
    });

    it('says when the level is above the threshold', () => {
        renderSummary({
            levelAccuracy: { percentage: 85, answered: 10, total: 10 },
        });

        expect(
            screen.getByText('You are above the 80% the exam needs.'),
        ).toBeInTheDocument();
        expect(screen.getByText('0%')).toBeInTheDocument();
    });

    it('lists each exercise with Try again', () => {
        const onTryAgain = renderSummary();

        fireEvent.click(
            screen.getByRole('button', { name: 'Try exercise 2 again' }),
        );

        expect(onTryAgain).toHaveBeenCalledWith(1);
    });

    it('completes the lesson only when asked', () => {
        const post = vi.spyOn(router, 'post');
        renderSummary();

        expect(post).not.toHaveBeenCalled();

        fireEvent.click(
            screen.getByRole('button', { name: 'Mark lesson as complete' }),
        );

        expect(post).toHaveBeenCalledWith(
            '/lessons/a1.u01.l01/complete',
            {},
            expect.objectContaining({ only: ['lesson'] }),
        );
        expect(
            screen.getByRole('link', { name: 'Back to the lesson' }),
        ).toHaveAttribute('href', '/lessons/a1.u01.l01');
    });

    it('says when the lesson is already complete', () => {
        renderSummary({
            lesson: { ...practiceProps().lesson, status: 'completed' },
        });

        expect(
            screen.getByText('You completed this lesson.'),
        ).toBeInTheDocument();
        expect(
            screen.queryByRole('button', { name: 'Mark lesson as complete' }),
        ).not.toBeInTheDocument();
    });
});

describe('summary without auto-graded exercises', () => {
    it('says there is no accuracy yet', () => {
        const props = practiceProps({
            exercises: [
                {
                    key: 'a1.u01.l01.e09',
                    type: 'writing',
                    skill: 'writing',
                    prompt: 'Write about your family.',
                    content: { min_words: 30, max_words: 80, rubric: [] },
                    passage: null,
                    has_audio: false,
                    position: 9,
                } as never,
            ],
        });
        render(
            <LessonSummary
                {...props}
                onTryAgain={vi.fn()}
                titleRef={createRef()}
            />,
        );

        expect(screen.getByText('No checked answers yet')).toBeInTheDocument();
    });
});
