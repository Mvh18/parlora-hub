import type { LessonType } from './lessons';

/** How many of a lesson's exercises are answered (self-assessed included). */
export type ExerciseCount = {
    answered: number;
    total: number;
};

/** What the lesson row offers: null when the lesson has no exercises. */
export type PracticeAction = 'start' | 'continue' | 'again';

export type PracticeLesson = {
    key: string;
    title: string;
    type: LessonType;
    exercises: ExerciseCount;
    /** Share right on the last try; null until an auto-graded exercise is answered. */
    accuracy: number | null;
    action: PracticeAction | null;
};

export type PracticeUnit = {
    key: string;
    position: number;
    title: string;
    lessons: PracticeLesson[];
};

export type PracticeLevel = {
    key: string;
    code: string;
    title: string;
    /** The level's practice accuracy; null when it has nothing to grade. */
    accuracy: number | null;
    units: PracticeUnit[];
};

/** The lesson to practise next, by the same rule as Home's Continue card. */
export type PracticeContinueLesson = {
    key: string;
    title: string;
    type: LessonType;
    unit: { position: number; title: string };
    level: { code: string };
    exercises: ExerciseCount;
};

export type PracticeIndexProps = {
    continueLesson: PracticeContinueLesson | null;
    /** Levels with lessons only; empty while no lessons are imported. */
    levels: PracticeLevel[];
};
