import { router } from '@inertiajs/react';
import {
    fireEvent,
    render,
    screen,
    waitFor,
    within,
} from '@testing-library/react';
import { afterEach, beforeAll, describe, expect, it, vi } from 'vite-plus/test';
import LessonShow from '@/pages/lessons/show';
import type { LessonShowProps } from '@/types';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

function props(overrides: Partial<LessonShowProps> = {}): LessonShowProps {
    return {
        lesson: {
            key: 'a1.u01.l02',
            type: 'grammar',
            title: 'The verb to be',
            theory: {
                en: '## I am\n\nEnglish theory',
                es: '## Yo soy\n\nTeoría en español',
            },
            vocabulary: [],
            passages: [],
            status: 'in_progress',
            unit: { key: 'a1.u01', position: 1, title: 'Hello, world' },
            level: { key: 'a1', code: 'A1', title: 'Beginner' },
        },
        theoryLocale: 'en',
        previous: { key: 'a1.u01.l01', title: 'Greetings' },
        next: { key: 'a1.u01.l03', title: 'Numbers' },
        practice: { answered: 1, total: 3 },
        ...overrides,
    };
}

// The theory renderer is lazy-loaded; load it once up front so a cold import
// on a slow file system does not outlast findBy's one-second wait.
beforeAll(async () => {
    await import('@/components/markdown-content');
}, 60_000);

afterEach(() => {
    vi.restoreAllMocks();
});

describe('LessonShow', () => {
    it('shows the level, unit, type and title', () => {
        render(<LessonShow {...props()} />);

        expect(
            screen.getByRole('heading', { level: 1, name: 'The verb to be' }),
        ).toBeInTheDocument();
        expect(
            screen.getByText('A1 · Unit 1 · Hello, world'),
        ).toBeInTheDocument();
        expect(screen.getByText('Grammar')).toBeInTheDocument();
    });

    it('renders the theory in the learner locale', async () => {
        render(<LessonShow {...props({ theoryLocale: 'es' })} />);

        expect(
            await screen.findByText('Teoría en español'),
        ).toBeInTheDocument();
        expect(screen.queryByText('English theory')).toBeNull();
    });

    it('switches the theory at once and saves the choice in the background', async () => {
        const put = vi.spyOn(router, 'put');

        render(<LessonShow {...props()} />);

        expect(await screen.findByText('English theory')).toBeInTheDocument();

        fireEvent.click(screen.getByRole('radio', { name: 'Spanish' }));

        expect(
            await screen.findByText('Teoría en español'),
        ).toBeInTheDocument();
        expect(screen.queryByText('English theory')).toBeNull();
        expect(put).toHaveBeenCalledTimes(1);
        expect(put).toHaveBeenCalledWith(
            '/settings/theory-locale',
            { theory_locale: 'es' },
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('offers no switch when the lesson has no translation', async () => {
        const base = props();

        render(
            <LessonShow
                {...props({
                    lesson: {
                        ...base.lesson,
                        theory: { en: '## Only English' },
                    },
                })}
            />,
        );

        expect(await screen.findByText('Only English')).toBeInTheDocument();
        expect(screen.queryByRole('radio')).toBeNull();
        expect(
            screen.queryByRole('group', { name: 'Theory language' }),
        ).toBeNull();
    });

    it('falls back to English when the saved locale has no text', async () => {
        const base = props();

        render(
            <LessonShow
                {...props({
                    theoryLocale: 'es',
                    lesson: {
                        ...base.lesson,
                        theory: { en: '## Only English' },
                    },
                })}
            />,
        );

        expect(await screen.findByText('Only English')).toBeInTheDocument();
    });

    it('offers "Mark as complete" while the lesson is open and posts it', async () => {
        const post = vi.spyOn(router, 'post');

        render(<LessonShow {...props()} />);

        expect(screen.queryByRole('button', { name: 'Undo' })).toBeNull();

        fireEvent.click(
            screen.getByRole('button', { name: 'Mark as complete' }),
        );

        await waitFor(() => expect(post).toHaveBeenCalledTimes(1));
        expect(post.mock.calls[0]?.[0]).toBe('/lessons/a1.u01.l02/complete');
    });

    it('offers "Undo" once the lesson is complete and deletes the completion', async () => {
        const del = vi.spyOn(router, 'delete');
        const base = props();

        render(
            <LessonShow
                {...props({ lesson: { ...base.lesson, status: 'completed' } })}
            />,
        );

        expect(
            screen.queryByRole('button', { name: 'Mark as complete' }),
        ).toBeNull();
        expect(
            screen.getByText('You completed this lesson.'),
        ).toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: 'Undo' }));

        await waitFor(() => expect(del).toHaveBeenCalledTimes(1));
        expect(del.mock.calls[0]?.[0]).toBe('/lessons/a1.u01.l02/complete');
    });

    it('links to the previous and next lessons', () => {
        render(<LessonShow {...props()} />);

        expect(screen.getByRole('link', { name: /Greetings/ })).toHaveAttribute(
            'href',
            '/lessons/a1.u01.l01',
        );
        expect(screen.getByRole('link', { name: /Numbers/ })).toHaveAttribute(
            'href',
            '/lessons/a1.u01.l03',
        );
    });

    it('hides the links at the edges of the level', () => {
        render(<LessonShow {...props({ previous: null, next: null })} />);

        expect(
            screen.queryByRole('navigation', { name: 'Lesson navigation' }),
        ).toBeNull();
    });

    it('keeps the buttons and links at least 44 px', () => {
        render(<LessonShow {...props()} />);

        const button = screen.getByRole('button', { name: 'Mark as complete' });

        expect(button.className).toMatch(/\bh-11\b/);
        expect(
            screen.getByRole('link', { name: 'All lessons' }).className,
        ).toMatch(/\bmin-h-11\b/);
    });

    it('lists no vocabulary section when the lesson has none', () => {
        render(<LessonShow {...props()} />);

        expect(
            screen.queryByRole('heading', { name: 'Vocabulary' }),
        ).toBeNull();
    });

    it('shows the vocabulary cards in order with meanings that follow the theory switch', async () => {
        const base = props();

        render(
            <LessonShow
                {...props({
                    lesson: {
                        ...base.lesson,
                        vocabulary: [
                            {
                                key: 'a1.u01.l02.v01',
                                term: 'hello',
                                kind: 'word',
                                meaning: { en: 'a greeting', es: 'hola' },
                                example: "Hello, I'm Anna.",
                            },
                            {
                                key: 'a1.u01.l02.v02',
                                term: 'wake up',
                                kind: 'phrasal_verb',
                                meaning: { en: 'stop sleeping' },
                                example: null,
                            },
                        ],
                    },
                })}
            />,
        );

        const section = screen.getByRole('region', { name: 'Vocabulary' });
        const terms = within(section)
            .getAllByRole('heading', { level: 3 })
            .map((heading) => heading.textContent);

        expect(terms).toEqual(['hello', 'wake up']);
        expect(screen.getByText('a greeting')).toBeInTheDocument();

        fireEvent.click(screen.getByRole('radio', { name: 'Spanish' }));

        expect(await screen.findByText('hola')).toBeInTheDocument();
        expect(screen.queryByText('a greeting')).toBeNull();
        // No Spanish meaning: English stays.
        expect(screen.getByText('stop sleeping')).toBeInTheDocument();
    });
});

describe('the Practice action', () => {
    it('links to the lesson exercises with the answered count', () => {
        render(<LessonShow {...props()} />);

        expect(screen.getByRole('link', { name: 'Practice' })).toHaveAttribute(
            'href',
            '/lessons/a1.u01.l02/practice',
        );
        expect(
            screen.getByText('1 of 3 exercises completed'),
        ).toBeInTheDocument();
    });

    it('is hidden when the lesson has no exercises', () => {
        render(
            <LessonShow {...props({ practice: { answered: 0, total: 0 } })} />,
        );

        expect(screen.queryByRole('link', { name: 'Practice' })).toBeNull();
    });
});
