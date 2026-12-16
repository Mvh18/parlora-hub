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
    visit: () => {},
    post: () => {},
    put: () => {},
    delete: () => {},
};
