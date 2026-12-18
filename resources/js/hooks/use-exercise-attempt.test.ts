import { act, renderHook } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { useExerciseAttempt } from '@/hooks/use-exercise-attempt';
import type { LearnerExercise } from '@/types';

const http = vi.hoisted(() => ({
    processing: false,
    transform: vi.fn(),
    post: vi.fn(),
    get: vi.fn(),
}));

vi.mock('@inertiajs/react', () => ({ useHttp: () => http }));

const choice: LearnerExercise = {
    key: 'a1.u01.l01.e01',
    type: 'multiple_choice',
    skill: 'grammar',
    prompt: 'Choose the right form.',
    content: {
        options: [
            { id: 'a', text: 'am' },
            { id: 'b', text: 'is' },
        ],
        multiple: false,
    },
    passage: null,
    has_audio: false,
    position: 1,
};

const attempt = { id: 7, status: 'graded', score: 100, is_correct: true };

/** An error shaped like Inertia's HttpResponseError. */
function responseError(status: number, headers: Record<string, string> = {}) {
    return Object.assign(new Error(`Request failed with status ${status}`), {
        response: { status, data: '', headers },
    });
}

/** The data the request would send, as useHttp's transform builds it. */
function sentData(): unknown {
    const transform = http.transform.mock.calls.at(-1)?.[0] as
        | ((data: object) => unknown)
        | undefined;

    return transform?.({});
}

let api: ReturnType<typeof useExerciseAttempt>;

beforeEach(() => {
    http.transform.mockReset();
    http.post.mockReset();
    http.get.mockReset();
    api = renderHook(() => useExerciseAttempt()).result.current;
});

describe('submit', () => {
    it('posts the answer as JSON to the exercise and maps a graded response', async () => {
        http.post.mockResolvedValue({
            attempt,
            items: [{ id: 'a', correct: true, expected: 'a' }],
            expected: { selected: ['a'] },
            explanation: 'We say *I am*.',
        });

        const outcome = await act(() =>
            api.submit(choice, { selected: ['a'] }),
        );

        expect(http.post).toHaveBeenCalledWith(
            '/exercises/a1.u01.l01.e01/attempts',
            expect.any(Object),
        );
        expect(sentData()).toEqual({ selected: ['a'] });
        expect(outcome).toEqual({
            ok: true,
            value: {
                kind: 'graded',
                attempt,
                items: [{ id: 'a', correct: true, expected: 'a' }],
                expected: { selected: ['a'] },
                explanation: 'We say *I am*.',
            },
        });
    });

    it('sends a recording as the audio field and maps step one', async () => {
        const audio = new Blob(['x'], { type: 'audio/webm' });
        const pending = {
            id: 8,
            status: 'awaiting_self_assessment',
            score: null,
            is_correct: null,
        };
        http.post.mockResolvedValue({
            attempt: pending,
            rubric: [
                { key: 'fluency', description: { en: 'Flow' }, max_points: 5 },
            ],
            model_answer: 'My name is Anna.',
            feedback: null,
            explanation: null,
        });

        const outcome = await act(() =>
            api.submit({ ...choice, type: 'speaking' } as never, {
                audio,
            }),
        );

        expect(sentData()).toEqual({ audio });
        expect(outcome).toMatchObject({
            ok: true,
            value: {
                kind: 'self_assessment',
                attempt: pending,
                model_answer: 'My name is Anna.',
            },
        });
    });

    it.each([
        [403, { kind: 'locked' }],
        [409, { kind: 'conflict' }],
        [404, { kind: 'not_found' }],
        [500, { kind: 'network' }],
    ])('maps %i to an attempt error', async (status, error) => {
        http.post.mockRejectedValue(responseError(status));

        await expect(
            act(() => api.submit(choice, { selected: ['a'] })),
        ).resolves.toEqual({ ok: false, error });
    });

    it('maps 429 to rate_limited with the Retry-After seconds', async () => {
        http.post.mockRejectedValue(
            responseError(429, { 'retry-after': '20' }),
        );

        await expect(
            act(() => api.submit(choice, { selected: ['a'] })),
        ).resolves.toEqual({
            ok: false,
            error: { kind: 'rate_limited', retryAfter: 20 },
        });
    });

    it('maps 429 without a usable header to rate_limited with no wait', async () => {
        http.post.mockRejectedValue(responseError(429));

        await expect(
            act(() => api.submit(choice, { selected: ['a'] })),
        ).resolves.toEqual({
            ok: false,
            error: { kind: 'rate_limited', retryAfter: null },
        });
    });

    it('maps 422 to invalid with the field messages', async () => {
        http.post.mockImplementation(
            async (
                _url: string,
                options: { onError?: (e: object) => void },
            ) => {
                options.onError?.({ selected: 'Choose an option.' });

                return undefined;
            },
        );

        await expect(
            act(() => api.submit(choice, { selected: [] })),
        ).resolves.toEqual({
            ok: false,
            error: {
                kind: 'invalid',
                errors: { selected: 'Choose an option.' },
            },
        });
    });

    it('maps a failure without a response to network', async () => {
        http.post.mockRejectedValue(new TypeError('Failed to fetch'));

        await expect(
            act(() => api.submit(choice, { selected: ['a'] })),
        ).resolves.toEqual({ ok: false, error: { kind: 'network' } });
    });
});

describe('selfAssess', () => {
    it('posts every criterion to the attempt', async () => {
        const saved = {
            attempt: { ...attempt, status: 'self_assessed', score: 90 },
            criteria: { content: 4, grammar: 5 },
        };
        http.post.mockResolvedValue(saved);

        const outcome = await act(() =>
            api.selfAssess(8, { content: 4, grammar: 5 }),
        );

        expect(http.post).toHaveBeenCalledWith(
            '/exercise-attempts/8/self-assessment',
            expect.any(Object),
        );
        expect(sentData()).toEqual({ criteria: { content: 4, grammar: 5 } });
        expect(outcome).toEqual({ ok: true, value: saved });
    });

    it('maps 409 to conflict', async () => {
        http.post.mockRejectedValue(responseError(409));

        await expect(
            act(() => api.selfAssess(8, { content: 4 })),
        ).resolves.toEqual({ ok: false, error: { kind: 'conflict' } });
    });
});

describe('resume', () => {
    it('reads the pending step one of the attempt', async () => {
        http.get.mockResolvedValue({
            attempt: {
                id: 8,
                status: 'awaiting_self_assessment',
                score: null,
                is_correct: null,
            },
            rubric: [],
            model_answer: 'My name is Anna.',
            feedback: { word_count: 30 },
            explanation: null,
        });

        const outcome = await act(() => api.resume(8));

        expect(http.get).toHaveBeenCalledWith(
            '/exercise-attempts/8/self-assessment',
            expect.any(Object),
        );
        expect(sentData()).toEqual({});
        expect(outcome).toMatchObject({
            ok: true,
            value: {
                kind: 'self_assessment',
                model_answer: 'My name is Anna.',
            },
        });
    });
});
