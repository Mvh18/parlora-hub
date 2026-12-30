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
        exercises: { answered: 4, total: 12 },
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

    it('shows how many of the lesson exercises are completed', () => {
        render(<ContinueCard lesson={lesson()} />);

        const bar = screen.getByRole('progressbar', {
            name: '4 of 12 exercises completed',
        });

        expect(bar).toHaveAttribute('aria-valuenow', '4');
        expect(bar).toHaveAttribute('aria-valuemax', '12');
    });

    it('shows 0 of 12 before any answer', () => {
        render(
            <ContinueCard
                lesson={lesson({ exercises: { answered: 0, total: 12 } })}
            />,
        );

        expect(
            screen.getByText('0 of 12 exercises completed'),
        ).toBeInTheDocument();
    });

    it('hides the count for a lesson without exercises', () => {
        render(
            <ContinueCard
                lesson={lesson({ exercises: { answered: 0, total: 0 } })}
            />,
        );

        expect(screen.queryByRole('progressbar')).toBeNull();
    });

    it('says the rest is locked when only locked levels are left', () => {
        render(<ContinueCard lesson={null} moreLocked />);

        expect(
            screen.getByRole('heading', {
                name: 'You have completed every lesson open to you',
            }),
        ).toBeInTheDocument();
        expect(screen.getByRole('link')).toHaveAttribute('href', '/lessons');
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
