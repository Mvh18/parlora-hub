import type { LessonStatus, LessonType, PassageKind } from './lessons';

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
    /** A locked level is one row: no accuracy and no units. */
    locked: boolean;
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

/* ------------------------------------------------------------------ */
/* The exercise player (/lessons/{key}/practice)                       */
/* ------------------------------------------------------------------ */

export type ExerciseType =
    | 'multiple_choice'
    | 'fill_gap'
    | 'reorder'
    | 'matching'
    | 'transformation'
    | 'dictation'
    | 'writing'
    | 'speaking';

/** An item a learner picks or places: an option, a token or a pair side. */
export type ExerciseItem = { id: string; text: string };

export type RubricCriterion = {
    key: string;
    /** Per-locale text; English is always present. */
    description: Record<string, string>;
    max_points: number;
};

/** The content of each type, as App\Data\Exercises\*Content serialises it. */
export type ExerciseContentMap = {
    multiple_choice: { options: ExerciseItem[]; multiple: boolean };
    /** `text` holds `{{gap-id}}` markers. */
    fill_gap: { text: string };
    reorder: { tokens: ExerciseItem[] };
    matching: { left: ExerciseItem[]; right: ExerciseItem[] };
    transformation: { sentence: string; keyword: string; max_words: number };
    /** null means unlimited plays. */
    dictation: { max_plays: number | null };
    writing: {
        task: string;
        min_words: number;
        max_words: number;
        rubric: RubricCriterion[];
    };
    speaking: {
        task: string;
        prep_seconds: number;
        max_seconds: number;
        rubric: RubricCriterion[];
    };
};

/** The answer of each type, in the shape the grading endpoint reads. */
export type ExerciseAnswerMap = {
    multiple_choice: { selected: string[] };
    fill_gap: { answers: Record<string, string> };
    reorder: { order: string[] };
    matching: { pairs: [string, string][] };
    transformation: { text: string };
    dictation: { text: string };
    writing: { text: string };
    speaking: { audio: Blob | null };
};

/**
 * An exercise as LearnerExercise shapes it: never a solution or an
 * explanation.
 */
export type LearnerExercise = {
    [T in ExerciseType]: {
        key: string;
        type: T;
        skill: string;
        prompt: string;
        content: ExerciseContentMap[T];
        /** The key of the passage it uses, if any. */
        passage: string | null;
        has_audio: boolean;
        position: number;
    };
}[ExerciseType];

export type AttemptStatus =
    | 'graded'
    | 'awaiting_self_assessment'
    | 'self_assessed';

/** The learner's last attempt at an exercise: never the answer. */
export type LastResult = {
    status: AttemptStatus;
    score: number | null;
    isCorrect: boolean | null;
    /** Only while the attempt awaits self-assessment. */
    attemptId?: number;
};

export type PracticePassage = {
    title: string;
    kind: PassageKind;
    body: string | null;
    audioUrl: string | null;
};

export type PracticeShowProps = {
    lesson: {
        key: string;
        title: string;
        type: LessonType;
        status: LessonStatus;
        level: { code: string };
        unit: { position: number; title: string };
    };
    exercises: LearnerExercise[];
    /** By exercise key; unanswered exercises are absent. */
    results: Record<string, LastResult>;
    /** By passage key. */
    passages: Record<string, PracticePassage>;
    /** Dictation audio URLs by exercise key, only where the file exists. */
    audio: Record<string, string>;
    levelAccuracy: {
        percentage: number | null;
        answered: number;
        total: number;
    };
    learnerAudioMaxKb: number;
};

/** The stored attempt as a grading response reports it. */
export type AttemptSummary = {
    id: number;
    status: AttemptStatus;
    score: number | null;
    is_correct: boolean | null;
};

/** One marked thing of an answer: a gap, an option, a pair, a word. */
export type GradedItem = {
    id: string;
    correct: boolean;
    expected: string | null;
};

/** What the server says about an answer it graded. */
export type GradedResult = {
    kind: 'graded';
    attempt: AttemptSummary;
    items: GradedItem[];
    /** The canonical answer, in the shape of the type's answer. */
    expected: Record<string, unknown>;
    explanation: string | null;
};

/** Step one of writing and speaking: what the learner scores against. */
export type SelfAssessmentStep = {
    kind: 'self_assessment';
    attempt: AttemptSummary;
    rubric: RubricCriterion[];
    model_answer: string | null;
    feedback: Record<string, unknown> | null;
    explanation: string | null;
};

export type GradingResult = GradedResult | SelfAssessmentStep;

/** A saved self-assessment: the attempt with its score and the points. */
export type SelfAssessmentSaved = {
    attempt: AttemptSummary;
    criteria: Record<string, number>;
};

/** Why a request about an attempt failed. The answer is always kept. */
export type AttemptError =
    | { kind: 'locked' }
    | { kind: 'rate_limited'; retryAfter: number | null }
    | { kind: 'invalid'; errors: Record<string, string> }
    | { kind: 'conflict' }
    | { kind: 'not_found' }
    | { kind: 'network' };
