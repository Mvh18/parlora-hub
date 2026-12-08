export type LessonType =
    | 'grammar'
    | 'vocabulary'
    | 'phrasal_verbs'
    | 'reading'
    | 'listening'
    | 'writing'
    | 'speaking';

/** A lesson never opened has no progress row: it is "not_started". */
export type LessonStatus = 'not_started' | 'in_progress' | 'completed';

export type LevelState = 'not_started' | 'in_progress' | 'completed';

export type LessonSummary = {
    key: string;
    type: LessonType;
    title: string;
    status: LessonStatus;
};

export type UnitSummary = {
    key: string;
    position: number;
    title: string;
    lessons: LessonSummary[];
};

export type CourseLevel = {
    key: string;
    code: string;
    title: string;
    percentage: number;
    state: LevelState;
    units: UnitSummary[];
};

export type ComingSoonLevel = {
    key: string;
    code: string;
    title: string;
};

export type LessonsIndexProps = {
    levels: CourseLevel[];
    comingSoon: ComingSoonLevel[];
    /** Key of the unit holding the lesson to continue, or null when none. */
    continueUnit: string | null;
};

export type TheoryLocale = 'en' | 'es';

/** Theory per content locale: only locales with a text are present. */
export type LessonTheory = Partial<Record<TheoryLocale, string>>;

export type LessonLink = {
    key: string;
    title: string;
};

export type VocabularyKind = 'word' | 'phrasal_verb' | 'expression';

export type VocabularyItem = {
    key: string;
    term: string;
    kind: VocabularyKind;
    /** Meaning per content locale; English is always present. */
    meaning: Partial<Record<TheoryLocale, string>>;
    example: string | null;
};

export type LessonDetail = {
    key: string;
    type: LessonType;
    title: string;
    theory: LessonTheory;
    vocabulary: VocabularyItem[];
    status: LessonStatus;
    unit: { key: string; position: number; title: string };
    level: { key: string; code: string; title: string };
};

export type LessonShowProps = {
    lesson: LessonDetail;
    theoryLocale: TheoryLocale;
    previous: LessonLink | null;
    next: LessonLink | null;
};
