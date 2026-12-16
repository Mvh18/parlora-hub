import type { LessonStatus, LessonType } from './lessons';
import type { ExerciseCount } from './practice';

/** The lesson Home offers under "Continue where you left off". */
export type ContinueLesson = {
    key: string;
    title: string;
    type: LessonType;
    /** "not_started" gets a Start button, "in_progress" a Continue one. */
    status: Exclude<LessonStatus, 'completed'>;
    unit: { position: number; title: string };
    level: { code: string };
    exercises: ExerciseCount;
};

/** Where the learner is, for the subtitle under the greeting. */
export type CurrentUnit = {
    position: number;
    title: string;
    levelCode: string;
};

export type HomeLevelState =
    | 'coming_soon'
    | 'not_started'
    | 'in_progress'
    | 'completed';

export type HomeLevel = {
    key: string;
    code: string;
    title: string;
    /** Null while the level is coming soon. */
    percentage: number | null;
    state: HomeLevelState;
};

export type HomeProps = {
    continueLesson: ContinueLesson | null;
    currentUnit: CurrentUnit | null;
    /** Empty while no lessons are imported: Home then shows its empty state. */
    levels: HomeLevel[];
};
