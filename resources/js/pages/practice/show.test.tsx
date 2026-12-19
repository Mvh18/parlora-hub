import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vite-plus/test';
import PracticeShow from '@/pages/practice/show';
import { practiceProps } from '@/test/exercises';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));
vi.mock('@/hooks/use-exercise-attempt', () => ({
    useExerciseAttempt: () => ({
        submit: vi.fn(),
        selfAssess: vi.fn(),
        resume: vi.fn(),
        processing: false,
    }),
}));

describe('practice show', () => {
    it('names the lesson, where it sits and links back to Practice', () => {
        render(<PracticeShow {...practiceProps()} />);

        expect(
            screen.getByRole('heading', {
                level: 1,
                name: 'I am, you are: the verb be',
            }),
        ).toBeInTheDocument();
        expect(screen.getByText('A1 · Unit 1 · Hello!')).toBeInTheDocument();
        expect(
            screen.getByRole('link', { name: 'All practice' }),
        ).toHaveAttribute('href', '/practice');
    });

    it('opens the player at the first exercise', () => {
        render(<PracticeShow {...practiceProps()} />);

        expect(
            screen.getByRole('heading', {
                level: 2,
                name: 'Choose the right form: I ___ from Brazil.',
            }),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('navigation', { name: 'Exercises' }),
        ).toBeInTheDocument();
    });
});
