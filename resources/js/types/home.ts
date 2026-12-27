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

/**
 * Whether the learner may study a level. `passed` comes from the level exam,
 * with the best passing score; `score` is null otherwise.
 */
export type HomeLevelAccess = {
    status: 'locked' | 'available' | 'passed';
    score: number | null;
};

export type HomeLevel = {
    key: string;
    code: string;
    title: string;
    /** Null while the level is coming soon. */
    percentage: number | null;
    state: HomeLevelState;
    access: HomeLevelAccess;
};

export type HomeExamNoticeReason = 'lessons_pending' | 'accuracy_low' | 'ready';

/**
 * Why the current level's exam is or is not open yet, computed on the
 * server: `remaining` lessons for `lessons_pending`, `accuracy` for
 * `accuracy_low`, both null otherwise.
 */
export type HomeExamNotice = {
    levelCode: string;
    reason: HomeExamNoticeReason;
    remaining: number | null;
    accuracy: number | null;
};

export type HomeProps = {
    continueLesson: ContinueLesson | null;
    currentUnit: CurrentUnit | null;
    /** Empty while no lessons are imported: Home then shows its empty state. */
    levels: HomeLevel[];
    /** Null when the current level has no exam notice to show. */
    examNotice: HomeExamNotice | null;
};
