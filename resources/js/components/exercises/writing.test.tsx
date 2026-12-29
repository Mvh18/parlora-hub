import { fireEvent, render, screen } from '@testing-library/react';
import { useState } from 'react';
import { describe, expect, it, vi } from 'vite-plus/test';
import { answerTypeOf } from '@/components/exercises/answer-types';
import { WritingAnswer } from '@/components/exercises/writing';
import { writing } from '@/test/exercises';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

const exercise = writing({
    content: {
        task: 'Write an email to a new friend.',
        min_words: 40,
        max_words: 80,
        rubric: [],
    },
});

const words = (count: number) => Array(count).fill('word').join(' ');

function Harness({ onChange }: { onChange?: (text: string) => void }) {
    const [value, setValue] = useState({ text: '' });

    return (
        <>
            <h2 id="prompt">{exercise.prompt}</h2>
            <WritingAnswer
                exercise={exercise}
                value={value}
                onChange={(next) => {
                    setValue(next);
                    onChange?.(next.text);
                }}
                result={null}
                labelledBy="prompt"
                audioUrl={null}
                audioMaxKb={10240}
            />
        </>
    );
}

const field = () => screen.getByRole('textbox', { name: 'Your text' });

const write = (text: string) =>
    fireEvent.change(field(), { target: { value: text } });

describe('writing', () => {
    it('shows the task and hands over the text as typed', () => {
        const onChange = vi.fn();
        render(<Harness onChange={onChange} />);

        expect(
            screen.getByText('Write an email to a new friend.'),
        ).toBeInTheDocument();

        write('Hi Sam,\n\nI am Ana.');

        expect(onChange).toHaveBeenLastCalledWith('Hi Sam,\n\nI am Ana.');
    });

    it.each([
        [30, '30 words: write at least 40.'],
        [40, '40 words, within 40 to 80.'],
        [80, '80 words, within 40 to 80.'],
        [81, '81 words: write at most 80.'],
    ])('describes a text of %i words by its range', (count, text) => {
        render(<Harness />);

        write(words(count));

        expect(field()).toHaveAccessibleDescription(text);
    });

    it('is complete with any text, whatever its length', () => {
        const isComplete = answerTypeOf(exercise).isComplete;

        expect(isComplete(exercise.content, { text: ' \n ' })).toBe(false);
        expect(isComplete(exercise.content, { text: words(3) })).toBe(true);
        expect(isComplete(exercise.content, { text: words(200) })).toBe(true);
    });
});
