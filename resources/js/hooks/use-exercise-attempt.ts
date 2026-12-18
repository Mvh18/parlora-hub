import { useHttp } from '@inertiajs/react';
import { useCallback } from 'react';
import {
    show as selfAssessmentShow,
    store as selfAssessmentStore,
} from '@/routes/exercise-attempts/self-assessment';
import { store as attemptStore } from '@/routes/exercises/attempts';
import type {
    AttemptError,
    GradingResult,
    LearnerExercise,
    SelfAssessmentSaved,
    SelfAssessmentStep,
} from '@/types';

/** A request's result: the value, or why it failed. It never throws. */
export type AttemptOutcome<T> =
    | { ok: true; value: T }
    | { ok: false; error: AttemptError };

type Payload = Record<string, unknown>;

type RequestOptions = { onError?: (errors: Record<string, string>) => void };

/**
 * The only module that knows the grading endpoints. Requests go through
 * Inertia's `useHttp` (CSRF, JSON or multipart, 422 parsing), and every
 * failure becomes an `AttemptError` so the player keeps the learner's
 * answer and decides what to show.
 */
export function useExerciseAttempt() {
    const http = useHttp({});

    const send = useCallback(
        async <T>(
            method: 'post' | 'get',
            url: string,
            payload: Payload,
            map: (response: unknown) => T,
        ): Promise<AttemptOutcome<T>> => {
            // useHttp sends its form data; transform swaps in this request's
            // payload (with a Blob it goes as multipart).
            http.transform(() => payload as never);
            let invalid: Record<string, string> | null = null;
            const options: RequestOptions = {
                onError: (errors) => {
                    invalid = errors;
                },
            };

            try {
                const response = await http[method](url, options);

                if (invalid !== null || response === undefined) {
                    return {
                        ok: false,
                        error: { kind: 'invalid', errors: invalid ?? {} },
                    };
                }

                return { ok: true, value: map(response) };
            } catch (error) {
                return { ok: false, error: errorOf(error) };
            }
        },
        [http],
    );

    const submit = useCallback(
        (exercise: LearnerExercise, payload: Payload) =>
            send(
                'post',
                attemptStore.url(exercise.key),
                payload,
                gradingResult,
            ),
        [send],
    );

    const selfAssess = useCallback(
        (attemptId: number, criteria: Record<string, number>) =>
            send(
                'post',
                selfAssessmentStore.url(attemptId),
                { criteria },
                (response) => response as SelfAssessmentSaved,
            ),
        [send],
    );

    const resume = useCallback(
        (attemptId: number) =>
            send(
                'get',
                selfAssessmentShow.url(attemptId),
                {},
                (response) => gradingResult(response) as SelfAssessmentStep,
            ),
        [send],
    );

    return { submit, selfAssess, resume, processing: http.processing };
}

/** Graded answers carry `items`; writing and speaking carry a `rubric`. */
function gradingResult(response: unknown): GradingResult {
    const body = response as Record<string, unknown>;

    return 'rubric' in body
        ? ({ kind: 'self_assessment', ...body } as GradingResult)
        : ({ kind: 'graded', ...body } as GradingResult);
}

type ResponseLike = {
    response: { status: number; headers?: Record<string, string> };
};

function hasResponse(error: unknown): error is ResponseLike {
    return (
        typeof error === 'object' &&
        error !== null &&
        'response' in error &&
        typeof (error as ResponseLike).response?.status === 'number'
    );
}

function errorOf(error: unknown): AttemptError {
    if (!hasResponse(error)) {
        return { kind: 'network' };
    }

    switch (error.response.status) {
        case 403:
            return { kind: 'locked' };
        case 404:
            return { kind: 'not_found' };
        case 409:
            return { kind: 'conflict' };
        case 429:
            return {
                kind: 'rate_limited',
                retryAfter: retryAfter(error.response.headers ?? {}),
            };
        default:
            return { kind: 'network' };
    }
}

/** Whole seconds from a Retry-After header, whatever its casing. */
function retryAfter(headers: Record<string, string>): number | null {
    const entry = Object.entries(headers).find(
        ([name]) => name.toLowerCase() === 'retry-after',
    );
    const seconds = entry === undefined ? Number.NaN : Number(entry[1]);

    return Number.isFinite(seconds) && seconds >= 0 ? Math.ceil(seconds) : null;
}
