/*
 * Exercise fixtures for the player's component tests: one valid learner
 * shape per type, and a page-props builder.
 */
import type {
    GradedResult,
    LearnerExercise,
    PracticeShowProps,
    SelfAssessmentStep,
} from '@/types';

type Of<T extends LearnerExercise['type']> = Extract<
    LearnerExercise,
    { type: T }
>;

const base = { skill: 'grammar', passage: null, has_audio: false };

export function multipleChoice(
    overrides: Partial<Of<'multiple_choice'>> = {},
): Of<'multiple_choice'> {
    return {
        ...base,
        key: 'a1.u01.l01.e01',
        type: 'multiple_choice',
        prompt: 'Choose the right form: I ___ from Brazil.',
        content: {
            options: [
                { id: 'a', text: 'am' },
                { id: 'b', text: 'is' },
                { id: 'c', text: 'are' },
            ],
            multiple: false,
        },
        position: 1,
        ...overrides,
    };
}

export function fillGap(
    overrides: Partial<Of<'fill_gap'>> = {},
): Of<'fill_gap'> {
    return {
        ...base,
        key: 'a1.u01.l01.e02',
        type: 'fill_gap',
        prompt: 'Complete with the verb be.',
        content: {
            text: 'She {{g1}} a teacher. I {{g2}} a student. We {{g3}} friends.',
        },
        position: 2,
        ...overrides,
    };
}

export function transformation(
    overrides: Partial<Of<'transformation'>> = {},
): Of<'transformation'> {
    return {
        ...base,
        key: 'a1.u01.l01.e03',
        type: 'transformation',
        prompt: 'Rewrite the sentence with the word given.',
        content: {
            sentence: 'I am not from Lima.',
            keyword: "aren't",
            max_words: 5,
        },
        position: 3,
        ...overrides,
    };
}

export function dictation(
    overrides: Partial<Of<'dictation'>> = {},
): Of<'dictation'> {
    return {
        ...base,
        skill: 'listening',
        key: 'a1.u01.l01.e04',
        type: 'dictation',
        prompt: 'Listen and write what you hear.',
        content: { max_plays: 2 },
        has_audio: true,
        position: 4,
        ...overrides,
    };
}

export function reorder(overrides: Partial<Of<'reorder'>> = {}): Of<'reorder'> {
    return {
        ...base,
        key: 'a1.u01.l01.e05',
        type: 'reorder',
        prompt: 'Put the words in order.',
        content: {
            tokens: [
                { id: 't2', text: 'you' },
                { id: 't1', text: 'Are' },
            ],
        },
        position: 5,
        ...overrides,
    };
}

export function matching(
    overrides: Partial<Of<'matching'>> = {},
): Of<'matching'> {
    return {
        ...base,
        key: 'a1.u01.l01.e06',
        type: 'matching',
        prompt: 'Match each phrase with its short form.',
        content: {
            left: [
                { id: 'l1', text: 'I am' },
                { id: 'l2', text: 'You are' },
            ],
            right: [
                { id: 'r2', text: "You're" },
                { id: 'r1', text: "I'm" },
                { id: 'r3', text: "He's" },
            ],
        },
        position: 6,
        ...overrides,
    };
}

export function writing(overrides: Partial<Of<'writing'>> = {}): Of<'writing'> {
    return {
        ...base,
        skill: 'writing',
        key: 'a1.u01.l01.e07',
        type: 'writing',
        prompt: 'Introduce yourself.',
        content: {
            task: 'Write three sentences about you.',
            min_words: 10,
            max_words: 40,
            rubric: [],
        },
        position: 7,
        ...overrides,
    };
}

/** A type whose component a later group adds: it still shows the placeholder. */
export function speaking(
    overrides: Partial<Of<'speaking'>> = {},
): Of<'speaking'> {
    return {
        ...base,
        skill: 'speaking',
        key: 'a1.u01.l01.e08',
        type: 'speaking',
        prompt: 'Say hello.',
        content: {
            task: 'Introduce yourself in three sentences.',
            prep_seconds: 30,
            max_seconds: 60,
            rubric: [],
        },
        position: 8,
        ...overrides,
    };
}

/** A graded response for an exercise. */
export function graded(
    score: number,
    overrides: Partial<GradedResult> = {},
): GradedResult {
    return {
        kind: 'graded',
        attempt: { id: 1, status: 'graded', score, is_correct: score === 100 },
        items: [],
        expected: {},
        explanation: null,
        ...overrides,
    };
}

/** Step one of a writing or speaking answer, waiting for its score. */
export function assessmentStep(
    overrides: Partial<SelfAssessmentStep> = {},
): SelfAssessmentStep {
    return {
        kind: 'self_assessment',
        attempt: {
            id: 8,
            status: 'awaiting_self_assessment',
            score: null,
            is_correct: null,
        },
        rubric: [
            {
                key: 'content',
                description: {
                    en: 'I answered the whole task.',
                    es: 'Respondí toda la tarea.',
                },
                max_points: 4,
            },
            {
                key: 'grammar',
                description: { en: 'My verbs are right.' },
                max_points: 4,
            },
            {
                key: 'organization',
                description: { en: 'My text is in order.' },
                max_points: 1,
            },
            {
                key: 'mechanics',
                description: { en: 'I used capital letters.' },
                max_points: 1,
            },
        ],
        model_answer: 'Hi! My name is Carla.',
        feedback: { word_count: 3 },
        explanation: null,
        ...overrides,
    };
}

export function practiceProps(
    overrides: Partial<PracticeShowProps> = {},
): PracticeShowProps {
    return {
        lesson: {
            key: 'a1.u01.l01',
            title: 'I am, you are: the verb be',
            type: 'grammar',
            status: 'in_progress',
            level: { code: 'A1' },
            unit: { position: 1, title: 'Hello!' },
        },
        exercises: [multipleChoice(), fillGap(), transformation()],
        results: {},
        passages: {},
        audio: {},
        levelAccuracy: { percentage: 40, answered: 5, total: 10 },
        learnerAudioMaxKb: 10240,
        ...overrides,
    };
}
