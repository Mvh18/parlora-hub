import { act, fireEvent, render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { VocabularyCard } from '@/components/vocabulary-card';
import { useSpeech } from '@/hooks/use-speech';
import { installSpeech, uninstallSpeech, voice } from '@/test/speech';
import type { TheoryLocale, VocabularyItem } from '@/types';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

const hello: VocabularyItem = {
    key: 'a1.u01.l02.v01',
    term: 'hello',
    kind: 'word',
    meaning: { en: 'a word you say when you meet someone', es: 'hola' },
    example: "Hello, I'm Anna.",
};

/** The card with the real hook, as the lesson page uses it. */
function Card({
    item = hello,
    locale = 'en',
}: {
    item?: VocabularyItem;
    locale?: TheoryLocale;
}) {
    const speech = useSpeech();

    return <VocabularyCard item={item} locale={locale} speech={speech} />;
}

afterEach(() => {
    uninstallSpeech();
});

describe('VocabularyCard', () => {
    it('shows the term, kind, meaning and example', () => {
        render(<Card />);

        expect(
            screen.getByRole('heading', { level: 3, name: 'hello' }),
        ).toBeInTheDocument();
        expect(screen.getByText('Word')).toBeInTheDocument();
        expect(
            screen.getByText('a word you say when you meet someone'),
        ).toBeInTheDocument();
        expect(screen.getByText("Hello, I'm Anna.")).toBeInTheDocument();
    });

    it('shows the meaning in the theory locale and falls back to English', () => {
        const { rerender } = render(<Card locale="es" />);

        expect(screen.getByText('hola')).toHaveAttribute('lang', 'es');

        rerender(
            <Card
                locale="es"
                item={{
                    ...hello,
                    kind: 'phrasal_verb',
                    meaning: { en: 'only English' },
                }}
            />,
        );

        expect(screen.getByText('only English')).toHaveAttribute('lang', 'en');
        expect(screen.getByText('Phrasal verb')).toBeInTheDocument();
    });

    it('renders no listen button without speech synthesis', () => {
        render(<Card />);

        expect(screen.queryByRole('button')).toBeNull();
    });

    it('renders no listen button without an English voice', () => {
        installSpeech([voice('es-ES')]);

        render(<Card />);

        expect(screen.queryByRole('button')).toBeNull();
    });

    it('speaks the term and the example with the en-US voice', () => {
        const speech = installSpeech([voice('en-GB'), voice('en-US')]);

        render(<Card />);

        fireEvent.click(
            screen.getByRole('button', { name: 'Listen to “hello”' }),
        );
        fireEvent.click(
            screen.getByRole('button', {
                name: 'Listen to the example for “hello”',
            }),
        );

        expect(
            speech
                .spoken()
                .map((utterance) => [utterance.text, utterance.voice?.lang]),
        ).toEqual([
            ['hello', 'en-US'],
            ["Hello, I'm Anna.", 'en-US'],
        ]);
    });

    it('shows the buttons once voices load late', () => {
        const speech = installSpeech([]);

        render(<Card />);

        expect(screen.queryByRole('button')).toBeNull();

        act(() => speech.setVoices([voice('en-US')]));

        expect(screen.getAllByRole('button')).toHaveLength(2);
    });

    it('offers only the term button when there is no example', () => {
        installSpeech([voice('en-US')]);

        render(<Card item={{ ...hello, example: null }} />);

        expect(screen.queryByText("Hello, I'm Anna.")).toBeNull();
        expect(screen.getAllByRole('button')).toHaveLength(1);
    });

    it('keeps the listen buttons at least 44 px', () => {
        installSpeech([voice('en-US')]);

        render(<Card />);

        for (const button of screen.getAllByRole('button')) {
            expect(button.className).toMatch(/\bsize-11\b/);
        }
    });
});
