import { fireEvent, render, screen, within } from '@testing-library/react';
import { useState } from 'react';
import { describe, expect, it, vi } from 'vite-plus/test';
import { answerTypes } from '@/components/exercises/answer-types';
import { graded, matching } from '@/test/exercises';
import type { GradedResult } from '@/types';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

const definition = answerTypes.matching!;

/** Renders the matching component with its value held in state. */
function Harness({ result = null }: { result?: GradedResult | null }) {
    const exercise = matching();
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
const left = (name: string | RegExp) =>
    within(screen.getByRole('group', { name: 'Phrases' })).getByRole('button', {
        name,
    });
const right = (name: string | RegExp) =>
    within(screen.getByRole('group', { name: 'Matches' })).getByRole('button', {
        name,
    });

describe('matching', () => {
    it('starts unpaired and incomplete', () => {
        render(<Harness />);

        expect(payload()).toEqual({ pairs: [] });
        expect(complete()).toBe('false');
        expect(left('I am')).toHaveAttribute('aria-pressed', 'false');
    });

    it('marks the active left item with aria-pressed, then pairs it with a right item', () => {
        render(<Harness />);

        fireEvent.click(left('I am'));
        expect(left('I am')).toHaveAttribute('aria-pressed', 'true');

        fireEvent.click(right("I'm"));

        expect(payload()).toEqual({ pairs: [['l1', 'r1']] });
        expect(left(/I am/)).toHaveAttribute('aria-pressed', 'false');
    });

    it('numbers each pair on both sides, in the order they were made', () => {
        render(<Harness />);

        fireEvent.click(left('You are'));
        fireEvent.click(right("You're"));
        fireEvent.click(left('I am'));
        fireEvent.click(right("I'm"));

        expect(left('You are, pair 1')).toBeInTheDocument();
        expect(right("You're, pair 1")).toBeInTheDocument();
        expect(left('I am, pair 2')).toBeInTheDocument();
        expect(right("I'm, pair 2")).toBeInTheDocument();
        // The number is visible text, never colour alone.
        expect(within(left('I am, pair 2')).getByText('2')).toBeInTheDocument();
    });

    it('unpairs when a paired item is activated, from either side', () => {
        render(<Harness />);

        fireEvent.click(left('I am'));
        fireEvent.click(right("I'm"));
        fireEvent.click(left('You are'));
        fireEvent.click(right("You're"));

        fireEvent.click(right("I'm, pair 1"));
        expect(payload()).toEqual({ pairs: [['l2', 'r2']] });

        fireEvent.click(left('You are, pair 1'));
        expect(payload()).toEqual({ pairs: [] });
    });

    it('ignores a right item when no left item is active', () => {
        render(<Harness />);

        fireEvent.click(right("I'm"));

        expect(payload()).toEqual({ pairs: [] });
    });

    it('lets the learner change the active left item before pairing', () => {
        render(<Harness />);

        fireEvent.click(left('I am'));
        fireEvent.click(left('You are'));

        expect(left('I am')).toHaveAttribute('aria-pressed', 'false');
        expect(left('You are')).toHaveAttribute('aria-pressed', 'true');

        fireEvent.click(right("You're"));
        expect(payload()).toEqual({ pairs: [['l2', 'r2']] });
    });

    it('is complete once every left item is paired, leaving distractors unused', () => {
        render(<Harness />);

        fireEvent.click(left('I am'));
        fireEvent.click(right("I'm"));
        expect(complete()).toBe('false');

        fireEvent.click(left('You are'));
        fireEvent.click(right("You're"));

        expect(complete()).toBe('true');
        expect(payload()).toEqual({
            pairs: [
                ['l1', 'r1'],
                ['l2', 'r2'],
            ],
        });
    });

    it('marks each pair and names the expected partner of a wrong one', () => {
        render(
            <Harness
                result={graded(50, {
                    items: [
                        { id: 'l1', correct: true, expected: 'r1' },
                        { id: 'l2', correct: false, expected: 'r2' },
                    ],
                })}
            />,
        );

        expect(screen.getByText('Right')).toBeInTheDocument();
        expect(screen.getByText('Wrong')).toBeInTheDocument();
        expect(screen.getByText("Expected: You're")).toBeInTheDocument();

        for (const button of screen.getAllByRole('button')) {
            expect(button).toBeDisabled();
        }
    });
});
