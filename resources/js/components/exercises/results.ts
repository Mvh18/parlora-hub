import type {
    AttemptSummary,
    ExerciseType,
    LastResult,
    LearnerExercise,
} from '@/types';

/** How an exercise's last try reads on its segment and in the summary. */
export type SegmentState =
    | 'correct'
    | 'partial'
    | 'wrong'
    | 'self_assessed'
    | 'pending'
    | 'unanswered';

export function segmentState(result: LastResult | undefined): SegmentState {
    if (result === undefined) {
        return 'unanswered';
    }

    if (result.status === 'awaiting_self_assessment') {
        return 'pending';
    }

    if (result.status === 'self_assessed') {
        return 'self_assessed';
    }

    if (result.score === 100) {
        return 'correct';
    }

    return (result.score ?? 0) > 0 ? 'partial' : 'wrong';
}

/** The page-prop shape of a fresh attempt the server just stored. */
export function lastResultOf(attempt: AttemptSummary): LastResult {
    return {
        status: attempt.status,
        score: attempt.score,
        isCorrect: attempt.is_correct,
        ...(attempt.status === 'awaiting_self_assessment'
            ? { attemptId: attempt.id }
            : {}),
    };
}

const SELF_ASSESSED: ExerciseType[] = ['writing', 'speaking'];

/** Writing and speaking are scored by the learner and never graded. */
export function isSelfAssessed(type: ExerciseType): boolean {
    return SELF_ASSESSED.includes(type);
}

/** A dictation can only be answered once its audio exists. */
export function isAnswerable(
    exercise: LearnerExercise,
    audio: Record<string, string>,
): boolean {
    return exercise.type !== 'dictation' || exercise.key in audio;
}

/**
 * The lesson's figures for the summary, by the server's rules: "answered"
 * counts every answerable exercise with a result (self-assessed ones once
 * scored), and accuracy is the share of auto-graded ones right on the last
 * try, null when the lesson has none.
 */
export function lessonFigures(
    exercises: LearnerExercise[],
    results: Record<string, LastResult>,
    audio: Record<string, string>,
): { answered: number; total: number; percentage: number | null } {
    const answerable = exercises.filter((exercise) =>
        isAnswerable(exercise, audio),
    );
    const answered = answerable.filter((exercise) => {
        const result = results[exercise.key];

        return (
            result !== undefined && result.status !== 'awaiting_self_assessment'
        );
    }).length;
    const graded = answerable.filter(
        (exercise) => !isSelfAssessed(exercise.type),
    );
    const right = graded.filter(
        (exercise) => results[exercise.key]?.isCorrect === true,
    ).length;

    return {
        answered,
        total: answerable.length,
        percentage:
            graded.length > 0
                ? Math.floor((100 * right) / graded.length)
                : null,
    };
}

/**
 * The `practice.player.state.*` line for a result. An attempt scored in
 * another tab (a 409) is self-assessed with a score this page never saw.
 */
export function stateLine(result: LastResult | undefined): string {
    const state = segmentState(result);

    return state === 'self_assessed' && result?.score === null
        ? 'self_assessed_elsewhere'
        : state;
}
