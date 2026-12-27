import { render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import Forbidden from '@/pages/errors/forbidden';
import { page } from '@/test/inertia';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

describe('forbidden page', () => {
    beforeEach(() => {
        // The lang/en/levels.php lines this page reads.
        Object.assign(page.props.translations, {
            levels: {
                locked: 'This level is locked.',
                forbidden: {
                    head: 'Locked',
                    title: 'This level is locked',
                    body: 'You can study a level once it is unlocked. Keep going with the levels open to you on Home.',
                    home: 'Back to Home',
                },
            },
        });
    });

    it('says the level is locked', () => {
        render(<Forbidden />);

        expect(
            screen.getByRole('heading', {
                level: 1,
                name: 'This level is locked',
            }),
        ).toBeInTheDocument();
        expect(
            screen.getByText(/You can study a level once it is unlocked/),
        ).toBeInTheDocument();
    });

    it('links back to Home with a 44 px target', () => {
        render(<Forbidden />);

        const link = screen.getByRole('link', { name: 'Back to Home' });

        expect(link).toHaveAttribute('href', '/home');
        expect(link).toHaveClass('h-11');
    });
});
