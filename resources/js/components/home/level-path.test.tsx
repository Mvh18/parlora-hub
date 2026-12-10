import { render, screen, within } from '@testing-library/react';
import { describe, expect, it, vi } from 'vite-plus/test';
import { LevelPath } from '@/components/home/level-path';
import type { HomeLevel } from '@/types';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

const levels: HomeLevel[] = [
    {
        key: 'a1',
        code: 'A1',
        title: 'Beginner',
        percentage: 100,
        state: 'completed',
    },
    {
        key: 'a2',
        code: 'A2',
        title: 'Elementary',
        percentage: 45,
        state: 'in_progress',
    },
    {
        key: 'b1',
        code: 'B1',
        title: 'Intermediate',
        percentage: 0,
        state: 'not_started',
    },
    {
        key: 'b2',
        code: 'B2',
        title: 'Upper intermediate',
        percentage: null,
        state: 'coming_soon',
    },
];

describe('LevelPath', () => {
    it('lists every level in order with its state', () => {
        render(<LevelPath levels={levels} />);

        const items = screen.getAllByRole('listitem');

        expect(items).toHaveLength(4);
        expect(items[0]).toHaveTextContent('A1');
        expect(items[0]).toHaveTextContent('Completed, 100%');
        expect(items[1]).toHaveTextContent('In progress, 45%');
        expect(items[2]).toHaveTextContent('Not started');
        expect(items[3]).toHaveTextContent('Coming soon');
    });

    it('exposes a progress bar named after the level for levels with lessons', () => {
        render(<LevelPath levels={levels} />);

        const bar = screen.getByRole('progressbar', { name: 'A2' });

        expect(bar).toHaveAttribute('aria-valuenow', '45');
        expect(bar).toHaveAttribute('aria-valuemin', '0');
        expect(bar).toHaveAttribute('aria-valuemax', '100');
        expect(screen.getAllByRole('progressbar')).toHaveLength(3);
    });

    it('shows coming-soon levels dimmed, without a bar or a percentage', () => {
        render(<LevelPath levels={levels} />);

        const soon = screen.getAllByRole('listitem')[3];

        expect(within(soon).queryByRole('progressbar')).toBeNull();
        expect(soon.textContent).not.toMatch(/\d%/);
    });
});
