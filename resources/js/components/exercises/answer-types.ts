import type { ComponentType } from 'react';
import { DictationAnswer } from '@/components/exercises/dictation';
import { FillGapAnswer, gapIds } from '@/components/exercises/fill-gap';
import { MultipleChoiceAnswer } from '@/components/exercises/multiple-choice';
import { MatchingAnswer } from '@/components/exercises/matching';
import { ReorderAnswer } from '@/components/exercises/reorder';
import { SpeakingAnswer } from '@/components/exercises/speaking';
import { TransformationAnswer } from '@/components/exercises/transformation';
import { WritingAnswer } from '@/components/exercises/writing';
import type {
    ExerciseAnswerMap,
    ExerciseContentMap,
    ExerciseType,
    GradedResult,
    LearnerExercise,
} from '@/types';

/** What the player hands every answer component. */
export type AnswerProps<T extends ExerciseType> = {
    exercise: Extract<LearnerExercise, { type: T }>;
    value: ExerciseAnswerMap[T];
    onChange: (value: ExerciseAnswerMap[T]) => void;
    /** Set once the answer is graded: the component turns read-only and marks it. */
    result: GradedResult | null;
    /** The id of the visible prompt, to label the answer group. */
    labelledBy: string;
    /** The dictation's audio URL; null for every other type. */
    audioUrl: string | null;
    /** The largest recording the server accepts, in kilobytes. */
    audioMaxKb: number;
};

export type AnswerDefinition<T extends ExerciseType> = {
    Component: ComponentType<AnswerProps<T>>;
    empty: (content: ExerciseContentMap[T]) => ExerciseAnswerMap[T];
    /** Check stays disabled until this holds. */
    isComplete: (
        content: ExerciseContentMap[T],
        value: ExerciseAnswerMap[T],
    ) => boolean;
};

const filled = (text: string) => text.trim() !== '';

/** The answer component of every exercise type. */
export const answerTypes: { [T in ExerciseType]: AnswerDefinition<T> } = {
    multiple_choice: {
        Component: MultipleChoiceAnswer,
        empty: () => ({ selected: [] }),
        isComplete: (_content, value) => value.selected.length > 0,
    },
    fill_gap: {
        Component: FillGapAnswer,
        empty: (content) => ({
            answers: Object.fromEntries(
                gapIds(content.text).map((id) => [id, '']),
            ),
        }),
        isComplete: (content, value) =>
            gapIds(content.text).every((id) => filled(value.answers[id] ?? '')),
    },
    reorder: {
        Component: ReorderAnswer,
        empty: () => ({ order: [] }),
        isComplete: (content, value) =>
            value.order.length === content.tokens.length,
    },
    matching: {
        Component: MatchingAnswer,
        empty: () => ({ pairs: [] }),
        isComplete: (content, value) =>
            content.left.every((item) =>
                value.pairs.some(([left]) => left === item.id),
            ),
    },
    transformation: {
        Component: TransformationAnswer,
        empty: () => ({ text: '' }),
        isComplete: (_content, value) => filled(value.text),
    },
    dictation: {
        Component: DictationAnswer,
        empty: () => ({ text: '' }),
        isComplete: (_content, value) => filled(value.text),
    },
    writing: {
        Component: WritingAnswer,
        empty: () => ({ text: '' }),
        isComplete: (_content, value) => filled(value.text),
    },
    speaking: {
        Component: SpeakingAnswer,
        empty: () => ({ audio: null }),
        isComplete: (_content, value) => value.audio !== null,
    },
};

/** The definition for an exercise's type, typed to that exercise. */
export function answerTypeOf<T extends ExerciseType>(
    exercise: Extract<LearnerExercise, { type: T }>,
): AnswerDefinition<T> {
    return answerTypes[exercise.type as T];
}

/** Whitespace-separated words, as the server counts them. */
export function wordCount(text: string): number {
    return text.trim() === '' ? 0 : text.trim().split(/\s+/u).length;
}
