/*
 * A stand-in for @inertiajs/react in component tests:
 *
 *     vi.mock('@inertiajs/react', () => import('@/test/inertia'));
 *
 * `page` is the current page; tests change `page.url` or `page.props` before
 * rendering. The translations mirror the lang/en lines the shell uses
 * (TranslationsTest checks that every key the front end uses exists).
 */
import type { InertiaLinkProps } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { toUrl } from '@/lib/utils';

export const page = {
    url: '/home',
    props: {
        name: 'Parlora Hub',
        auth: {
            user: {
                id: 1,
                name: 'Alex Doe',
                email: 'alex@example.com',
                email_verified_at: null,
                created_at: '',
                updated_at: '',
            },
        },
        features: { registration: true },
        sidebarOpen: true,
        locale: 'en',
        translations: {
            app: { brand: { name: 'Parlora', product: 'Hub' } },
            nav: {
                main: 'Main',
                toggle_sidebar: 'Toggle sidebar',
                home: 'Home',
                lessons: 'Lessons',
                practice: 'Practice',
                settings: 'Settings',
                log_out: 'Log out',
            },
            home: {
                head: 'Home',
                greeting: {
                    morning: 'Good morning, :name',
                    afternoon: 'Good afternoon, :name',
                    evening: 'Good evening, :name',
                },
                subtitle: {
                    current: "You're on unit :position of :level · :title",
                    done: 'You have completed every lesson available so far.',
                },
                empty: {
                    title: 'Your lessons are on their way',
                    body: 'Lessons, practice and exams will appear here as each section opens.',
                },
                continue: {
                    eyebrow: 'Continue where you left off',
                    where: 'Unit :position of :level · :type',
                    start: 'Start',
                    resume: 'Continue',
                    action_label: ':action: :title',
                    exercises: ':answered of :total exercises completed',
                    done: {
                        title: 'You have completed every lesson',
                        body: 'Nothing is left to continue. Revisit any lesson whenever you like.',
                        link: 'Browse lessons',
                    },
                    locked: {
                        title: 'You have completed every lesson open to you',
                        body: 'The next lessons are in a locked level. Revisit any lesson whenever you like.',
                    },
                },
                levels: {
                    title: 'Level path',
                    state: {
                        not_started: 'Not started',
                        in_progress: 'In progress, :percentage%',
                        completed: 'Completed, :percentage%',
                        coming_soon: 'Coming soon',
                    },
                },
            },
            lessons: {
                head: 'Lessons',
                title: 'Lessons',
                subtitle:
                    'Every level, unit and lesson of the course, in order.',
                level: ':code · :title',
                percentage: ':percentage% complete',
                unit: 'Unit :position',
                lesson_count: ':count lesson|:count lessons',
                type: {
                    grammar: 'Grammar',
                    vocabulary: 'Vocabulary',
                    phrasal_verbs: 'Phrasal verbs',
                    reading: 'Reading',
                    listening: 'Listening',
                    writing: 'Writing',
                    speaking: 'Speaking',
                },
                status: {
                    not_started: 'Not started',
                    in_progress: 'In progress',
                    completed: 'Completed',
                },
                show: {
                    back: 'All lessons',
                    where: ':code · Unit :position · :title',
                    theory: 'Theory',
                    no_theory: 'This lesson has no theory yet.',
                    locale: {
                        label: 'Theory language',
                        en: 'English',
                        es: 'Spanish',
                        en_short: 'EN',
                        es_short: 'ES',
                    },
                    complete: 'Mark as complete',
                    undo: 'Undo',
                    completed: 'You completed this lesson.',
                    practice: {
                        action: 'Practice',
                        completed: ':answered of :total exercises completed',
                    },
                    navigation: 'Lesson navigation',
                    previous: 'Previous',
                    next: 'Next',
                },
                vocabulary: {
                    title: 'Vocabulary',
                    kind: {
                        word: 'Word',
                        phrasal_verb: 'Phrasal verb',
                        expression: 'Expression',
                    },
                    listen_term: 'Listen to “:term”',
                    listen_example: 'Listen to the example for “:term”',
                },
                markdown: { table: 'Scrollable table' },
                passages: {
                    title: 'Reading and listening',
                    notice: 'Practice with these passages arrives later. For now, read and listen.',
                    kind: { reading: 'Reading', listening: 'Listening' },
                    player: 'Audio: :title',
                    audio_coming_soon: 'Audio coming soon',
                },
                coming_soon: {
                    title: 'Coming soon',
                    body: 'These levels open as their lessons are written.',
                },
                empty: {
                    title: 'Your lessons are on their way',
                    body: 'No lessons have been published yet.',
                },
            },
            practice: {
                head: 'Practice',
                title: 'Practice',
                subtitle:
                    'Answer the exercises of each lesson. Your last try on each one counts.',
                empty: {
                    title: 'Practice is on its way',
                    body: 'Exercises appear here once lessons are imported. Come back soon.',
                },
                continue: {
                    eyebrow: 'Continue where you left off',
                    where: 'Unit :position of :level · :type',
                    action: 'Continue practice',
                    action_label: 'Continue practice: :title',
                },
                exercises_completed: ':answered of :total exercises completed',
                completed: ':answered of :total completed',
                right: ':percentage% right',
                no_exercises: 'No exercises yet',
                level: {
                    title: ':code · :title',
                    accuracy: ':code practice accuracy: :percentage%',
                },
                unit: 'Unit :position',
                action: {
                    start: 'Start',
                    continue: 'Continue',
                    again: 'Practice again',
                    label: ':action: :title',
                },
                player: {
                    head: 'Practice: :title',
                    back: 'All practice',
                    where: ':code · Unit :position · :title',
                    progress: 'Exercises',
                    segment: 'Exercise :number: :state',
                    state: {
                        correct: 'right',
                        partial: 'partly right, :score%',
                        wrong: 'wrong',
                        self_assessed: 'self-assessed, :score%',
                        self_assessed_elsewhere: 'self-assessed',
                        pending: 'score pending',
                        unanswered: 'not answered',
                    },
                    counter: 'Exercise :number of :total',
                    last_try: 'Last try: :score%',
                    self_assessed: 'Self-assessed: :score%',
                    self_assessed_elsewhere: 'Self-assessed',
                    pending: 'Score pending',
                    check: 'Check',
                    skip: 'Skip',
                    try_again: 'Try again',
                    continue: 'Continue',
                    summary: 'See summary',
                },
                feedback: {
                    correct: 'Correct!',
                    partial: 'Almost there',
                    wrong: 'Not quite',
                    score: ':right of :total · :percentage%',
                    expected: 'Expected answer',
                    explanation: 'Why',
                    right: 'Right',
                    wrong_item: 'Wrong',
                    expected_item: 'Expected: :value',
                },
                assessment: {
                    title: 'Score your answer',
                    hint: 'Compare your answer with the model and give yourself points for each line.',
                    answer: 'Your answer',
                    answer_saved:
                        "Your answer is saved, but it can't be shown again here.",
                    model: 'Model answer',
                    total_label: 'Your score',
                    total: ':points of :total',
                    save: 'Save score',
                    later: 'Score later',
                    saved: 'Score saved',
                    note: 'You score this one yourself, so it does not count towards the 80% practice accuracy.',
                    elsewhere: 'You already scored this answer',
                    loading: 'Loading your answer to score…',
                    load_failed:
                        "We couldn't load your pending score. Check your connection and try again.",
                    save_failed:
                        "We couldn't save your score. Check your connection and try again.",
                },
                answer: {
                    choose_one: 'Choose one answer.',
                    choose_many: 'Choose every right answer.',
                    gap: 'Gap :number of :total',
                    keyword: 'Use the word',
                    source: 'Original sentence',
                    rewrite: 'Your sentence',
                    words: ':count of :max words',
                    reorder: {
                        hint: 'Tap the words in the right order. Tap a placed word to return it.',
                        answer: 'Your answer',
                        bank: 'Words to place',
                        placeholder: 'Your answer appears here.',
                        return: 'Return :word',
                        placed: 'Placed :word.',
                        returned: 'Returned :word.',
                        line: 'Your answer: :answer',
                        empty_line: 'Your answer is empty',
                    },
                    matching: {
                        hint: 'Tap a phrase, then tap its match. Tap a paired item to undo the pair.',
                        left: 'Phrases',
                        right: 'Matches',
                        paired: ':text, pair :number',
                    },
                    dictation: {
                        play: 'Play the audio',
                        plays_left: ':count play left|:count plays left',
                        no_plays: 'No plays left',
                        input: 'What you hear',
                        no_audio: "Audio isn't available yet",
                        no_audio_body:
                            'Skip this dictation for now: it does not count until its audio arrives.',
                        heard: 'Word by word',
                    },
                    writing: {
                        input: 'Your text',
                        inside: ':count words, within :min to :max.',
                        short: ':count words: write at least :min.',
                        long: ':count words: write at most :max.',
                    },
                    speaking: {
                        preparing: "Get ready: think about what you'll say",
                        ready: 'Ready when you are',
                        start_now: 'Start recording now',
                        start: 'Start recording',
                        limit: 'Up to :max. Hub asks for your microphone when you start.',
                        requesting: 'Waiting for your microphone…',
                        recording: 'Recording',
                        elapsed: ':elapsed / :max',
                        auto_stop: 'Recording stops by itself at :max.',
                        stop: 'Stop recording',
                        cancel: 'Cancel',
                        review: 'Your recording · :time',
                        player: 'Your recording',
                        review_hint:
                            "Listen back before you send it. Next you'll compare it with a model answer and score yourself.",
                        again: 'Record again',
                        send: 'Send recording',
                        too_large: {
                            title: 'This recording is too large',
                            body: 'It was not sent. Record a shorter one.',
                        },
                        denied: {
                            title: "Hub can't use your microphone",
                            body: 'Allow microphone access for this site in your browser settings, then start recording again. You can also skip this exercise.',
                        },
                        failed: {
                            title: "We couldn't record your voice",
                            body: 'Check that a microphone is connected and that no other app is using it, then start recording again. You can also skip this exercise.',
                        },
                        unsupported: {
                            title: "This browser can't record here",
                            body: 'Recording needs an up-to-date browser and a secure (HTTPS) address. You can skip this exercise.',
                        },
                    },
                },
                passage: {
                    reading: 'Reading: :title',
                    listening: 'Listening: :title',
                    player: 'Audio: :title',
                    audio_coming_soon: 'Audio coming soon',
                },
                error: {
                    locked: {
                        title: 'This level is locked',
                        body: "Pass the previous level's exam to practise this lesson.",
                        link: 'Back to Practice',
                    },
                    rate_limited:
                        "You're answering very fast. Try again in :seconds seconds.",
                    rate_limited_now:
                        "You're answering very fast. Wait a moment and try again.",
                    network:
                        "We couldn't check your answer. Check your connection and try again.",
                    retry: 'Retry',
                    conflict: 'This answer was already scored.',
                    not_found:
                        'This exercise is no longer available. Skip it to go on.',
                    invalid: 'Your answer could not be checked.',
                },
                summary: {
                    title: 'Lesson summary',
                    accuracy: 'Lesson accuracy',
                    percentage: ':percentage%',
                    no_accuracy: 'No checked answers yet',
                    answered: ':answered of :total answered',
                    level: ':code practice accuracy',
                    threshold: 'The :code exam needs :threshold%.',
                    ready: 'You are above the :threshold% the exam needs.',
                    exercises: 'Exercises',
                    row: 'Exercise :number',
                    try_again_label: 'Try exercise :number again',
                    complete: 'Mark lesson as complete',
                    completed: 'You completed this lesson.',
                    note: 'Answering every exercise does not complete the lesson: mark it when you are ready.',
                    lesson: 'Back to the lesson',
                },
            },
        },
    },
};

export function usePage() {
    return page;
}

export function Head() {
    return null;
}

export function Link({
    href,
    prefetch: _prefetch,
    children,
    ...props
}: Omit<InertiaLinkProps, 'href'> & {
    href: NonNullable<InertiaLinkProps['href']>;
    children?: ReactNode;
}) {
    return (
        <a href={toUrl(href)} {...(props as Record<string, unknown>)}>
            {children}
        </a>
    );
}

export const router = {
    flushAll: () => {},
    reload: () => {},
    visit: () => {},
    post: () => {},
    put: () => {},
    delete: () => {},
};
