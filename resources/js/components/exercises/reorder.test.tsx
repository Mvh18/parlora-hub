import { fireEvent, render, screen, within } from '@testing-library/react';
import { useState } from 'react';
import { describe, expect, it, vi } from 'vite-plus/test';
import { answerTypes } from '@/components/exercises/answer-types';
import { graded, reorder } from '@/test/exercises';
import type { GradedResult } from '@/types';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

const definition = answerTypes.reorder!;

/** Renders the reorder component with its value held in state. */
function Harness({ result = null }: { result?: GradedResult | null }) {
    const exercise = reorder();
    const [value, setValue] = useState(() =>
        definition.empty(exercise.content),
    );
    const Component = definition.Component;

    return (
        <>
            <p id="prompt">{exercise.prompt}</p>
            <Component
                exercise={exercise}
                value={value}
                onChange={setValue}
                result={result}
                labelledBy="prompt"
                audioUrl={null}
                audioMaxKb={10240}
            />
            <output data-testid="complete">
                {String(definition.isComplete(exercise.content, value))}
            </output>
            <output data-testid="payload">{JSON.stringify(value)}</output>
        </>
    );
}

const complete = () => screen.getByTestId('complete').textContent;
const payload = () => JSON.parse(screen.getByTestId('payload').textContent!);
const answerLine = () => screen.getByRole('list', { name: 'Your answer' });
const bank = () => screen.getByRole('group', { name: 'Words to place' });

describe('reorder', () => {
    it('starts with every token in the bank and an empty answer line', () => {
        render(<Harness />);

        expect(
            within(bank())
                .getAllByRole('button')
                .map((b) => b.textContent),
        ).toEqual(['you', 'Are']);
        expect(within(answerLine()).queryAllByRole('button')).toHaveLength(0);
        expect(complete()).toBe('false');
        expect(payload()).toEqual({ order: [] });
    });

    it('places a token at the end of the answer line and returns it', () => {
        render(<Harness />);

        fireEvent.click(within(bank()).getByRole('button', { name: 'Are' }));
        fireEvent.click(within(bank()).getByRole('button', { name: 'you' }));

        // The DOM order of the answer line is the answer.
        expect(
            within(answerLine())
                .getAllByRole('button')
                .map((button) => button.textContent),
        ).toEqual(['Are', 'you']);
        expect(payload()).toEqual({ order: ['t1', 't2'] });
        expect(complete()).toBe('true');
        expect(within(bank()).queryAllByRole('button')).toHaveLength(0);

        fireEvent.click(
            within(answerLine()).getByRole('button', { name: 'Return Are' }),
        );

        expect(payload()).toEqual({ order: ['t2'] });
        expect(complete()).toBe('false');
        expect(
            within(bank()).getByRole('button', { name: 'Are' }),
        ).toBeInTheDocument();
    });

    it('keeps the answer order when a token in the middle returns', () => {
        render(<Harness />);

        fireEvent.click(within(bank()).getByRole('button', { name: 'you' }));
        fireEvent.click(within(bank()).getByRole('button', { name: 'Are' }));
        fireEvent.click(
            within(answerLine()).getByRole('button', { name: 'Return you' }),
        );
        fireEvent.click(within(bank()).getByRole('button', { name: 'you' }));

        expect(payload()).toEqual({ order: ['t1', 't2'] });
    });

    it('announces each change through a polite live region', () => {
        render(<Harness />);

        // Not by role: the harness's own <output> elements are statuses too.
        const live = document.querySelector<HTMLElement>(
            '[role="status"][aria-live="polite"]',
        )!;
        expect(live).toBeInTheDocument();

        fireEvent.click(within(bank()).getByRole('button', { name: 'Are' }));
        expect(live).toHaveTextContent('Placed Are. Your answer: Are');

        fireEvent.click(
            within(answerLine()).getByRole('button', { name: 'Return Are' }),
        );
        expect(live).toHaveTextContent('Returned Are. Your answer is empty');
    });

    it('works with the keyboard alone: native buttons, Tab order', () => {
        render(<Harness />);

        for (const button of screen.getAllByRole('button')) {
            expect(button.tagName).toBe('BUTTON');
            expect(button).toHaveAttribute('type', 'button');
            expect(button).not.toHaveAttribute('tabindex', '-1');
        }
    });

    it('marks the answer line and turns read-only once graded', () => {
        render(
            <Harness
                result={graded(0, {
                    items: [{ id: 'order', correct: false, expected: null }],
                })}
            />,
        );

        expect(screen.getByText('Wrong')).toBeInTheDocument();

        for (const button of screen.getAllByRole('button')) {
            expect(button).toBeDisabled();
        }
    });

    it('marks a right answer line as right', () => {
        render(
            <Harness
                result={graded(100, {
                    items: [{ id: 'order', correct: true, expected: null }],
                })}
            />,
        );

        expect(screen.getByText('Right')).toBeInTheDocument();
    });
});
