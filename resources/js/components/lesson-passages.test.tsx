import { render, screen } from '@testing-library/react';
import { beforeAll, describe, expect, it, vi } from 'vite-plus/test';
import { LessonPassages } from '@/components/lesson-passages';
import type { LessonPassage } from '@/types';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

// Markdown loads its renderer lazily; load it once up front so the reading
// test does not race the first dynamic import on a slow file system.
beforeAll(async () => {
    await import('@/components/markdown-content');
}, 60_000);

const reading: LessonPassage = {
    key: 'a1.u01.reading',
    title: 'My new neighbours',
    kind: 'reading',
    body: 'Hi, I am **Ana**. I live in Madrid.',
    audioUrl: null,
};

const listening: LessonPassage = {
    key: 'a1.u02.listening',
    title: 'A family photo',
    kind: 'listening',
    body: null,
    audioUrl: '/passages/a1.u02.listening/audio',
};

describe('LessonPassages', () => {
    it('renders nothing without passages', () => {
        const { container } = render(<LessonPassages passages={[]} />);

        expect(container).toBeEmptyDOMElement();
    });

    it('shows a reading passage with its title, body and the practice notice', async () => {
        render(<LessonPassages passages={[reading]} />);

        expect(
            screen.getByRole('heading', {
                level: 3,
                name: 'My new neighbours',
            }),
        ).toBeInTheDocument();
        expect(screen.getByText('Reading')).toBeInTheDocument();
        expect(
            screen.getByText(/Practice with these passages arrives later/),
        ).toBeInTheDocument();
        expect(await screen.findByText('Ana')).toBeInTheDocument();
        expect(document.querySelector('audio')).toBeNull();
    });

    it('plays a listening passage on demand only', () => {
        render(<LessonPassages passages={[listening]} />);

        const audio = screen.getByLabelText('Audio: A family photo');

        expect(audio.tagName).toBe('AUDIO');
        expect(audio).toHaveAttribute(
            'src',
            '/passages/a1.u02.listening/audio',
        );
        expect(audio).toHaveAttribute('preload', 'none');
        expect(audio).toHaveAttribute('controls');
        expect(screen.queryByText('Audio coming soon')).toBeNull();
    });

    it('says the audio is coming soon while the file is missing', () => {
        render(
            <LessonPassages passages={[{ ...listening, audioUrl: null }]} />,
        );

        expect(screen.getByText('Audio coming soon')).toBeInTheDocument();
        expect(document.querySelector('audio')).toBeNull();
    });

    it('keeps the passages in the order given', () => {
        render(<LessonPassages passages={[listening, reading]} />);

        const titles = screen
            .getAllByRole('heading', { level: 3 })
            .map((heading) => heading.textContent);

        expect(titles).toEqual(['A family photo', 'My new neighbours']);
    });
});
