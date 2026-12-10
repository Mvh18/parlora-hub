import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vite-plus/test';
import { ContinueCard } from '@/components/home/continue-card';
import type { ContinueLesson } from '@/types';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

function lesson(overrides: Partial<ContinueLesson> = {}): ContinueLesson {
    return {
        key: 'a1.u05.l02',
        title: 'Past simple',
        type: 'grammar',
        status: 'in_progress',
        unit: { position: 5, title: 'Free time' },
        level: { code: 'A1' },
        ...overrides,
    };
}

describe('ContinueCard', () => {
    it('offers Continue for a lesson already opened', () => {
        render(<ContinueCard lesson={lesson()} />);

        expect(
            screen.getByRole('heading', { name: 'Past simple' }),
        ).toBeInTheDocument();
        expect(screen.getByText('Unit 5 of A1 · Grammar')).toBeInTheDocument();

        const link = screen.getByRole('link', {
            name: 'Continue: Past simple',
        });

        expect(link).toHaveTextContent('Continue');
        expect(link).toHaveAttribute('href', '/lessons/a1.u05.l02');
    });

    it('offers Start for a lesson never opened', () => {
        render(<ContinueCard lesson={lesson({ status: 'not_started' })} />);

        expect(
            screen.getByRole('link', { name: 'Start: Past simple' }),
        ).toHaveTextContent('Start');
        expect(screen.queryByText('Continue')).toBeNull();
    });

    it('says everything is done and links to the lessons', () => {
        render(<ContinueCard lesson={null} />);

        expect(
            screen.getByRole('heading', {
                name: 'You have completed every lesson',
            }),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('link', { name: 'Browse lessons' }),
        ).toHaveAttribute('href', '/lessons');
    });
});
