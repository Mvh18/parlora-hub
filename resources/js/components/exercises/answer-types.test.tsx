import { act, fireEvent, render, screen, within } from '@testing-library/react';
import { useState } from 'react';
import { describe, expect, it, vi } from 'vite-plus/test';
import {
    answerTypeOf,
    answerTypes,
    wordCount,
} from '@/components/exercises/answer-types';
import type { AnswerProps } from '@/components/exercises/answer-types';
import { gapIds, parts } from '@/components/exercises/fill-gap';
import {
    dictation,
    fillGap,
    graded,
    matching,
    multipleChoice,
    reorder,
    transformation,
    speaking,
    writing,
} from '@/test/exercises';
import type { ExerciseType, GradedResult } from '@/types';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

/** Renders a type's answer component with its value held in state. */
function Harness<T extends ExerciseType>({
    exercise,
    result = null,
    audioUrl = null,
}: {
    exercise: AnswerProps<T>['exercise'];
    result?: GradedResult | null;
    audioUrl?: string | null;
}) {
    const definition = answerTypes[exercise.type as T];
    const [value, setValue] = useState(() =>
        definition.empty(exercise.content as never),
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
                audioUrl={audioUrl}
                audioMaxKb={10240}
            />
            <output data-testid="complete">
                {String(
                    definition.isComplete(
                        exercise.content as never,
                        value as never,
                    ),
                )}
            </output>
        </>
    );
}

const complete = () => screen.getByTestId('complete').textContent;

describe('the registry', () => {
    it('has a component for every type', () => {
        expect(answerTypeOf(multipleChoice())).toBeDefined();
        expect(answerTypeOf(fillGap())).toBeDefined();
        expect(answerTypeOf(transformation())).toBeDefined();
        expect(answerTypeOf(dictation())).toBeDefined();
        expect(answerTypeOf(reorder())).toBeDefined();
        expect(answerTypeOf(writing())).toBeDefined();
        expect(answerTypeOf(matching())).toBeDefined();
        expect(answerTypeOf(speaking())).toBeDefined();
    });

    it('counts words', () => {
        expect(wordCount('  I   am here ')).toBe(3);
        expect(wordCount('')).toBe(0);
    });
});

describe('multiple choice', () => {
    it('is a radio group labelled by the prompt, complete once one is picked', () => {
        render(<Harness exercise={multipleChoice()} />);

        const group = screen.getByRole('radiogroup', {
            name: 'Choose the right form: I ___ from Brazil.',
        });
        expect(group).toHaveAccessibleDescription('Choose one answer.');
        expect(complete()).toBe('false');

        fireEvent.click(within(group).getByRole('radio', { name: 'am' }));

        expect(complete()).toBe('true');
    });

    it('uses checkboxes when several answers are right', () => {
        render(
            <Harness
                exercise={multipleChoice({
                    content: { ...multipleChoice().content, multiple: true },
                })}
            />,
        );

        fireEvent.click(screen.getByRole('checkbox', { name: 'am' }));
        fireEvent.click(screen.getByRole('checkbox', { name: 'are' }));

        expect(screen.getByRole('checkbox', { name: 'am' })).toBeChecked();
        expect(screen.getByRole('checkbox', { name: 'are' })).toBeChecked();
        expect(
            screen.getByText('Choose every right answer.'),
        ).toBeInTheDocument();
    });

    it('disables the options once graded', () => {
        render(
            <Harness
                exercise={multipleChoice()}
                result={graded(0, {
                    items: [{ id: 'a', correct: false, expected: 'a' }],
                })}
            />,
        );

        for (const radio of screen.getAllByRole('radio')) {
            expect(radio).toBeDisabled();
        }
    });
});

describe('fill gap', () => {
    it('splits the text around its gaps', () => {
        expect(gapIds(fillGap().content.text)).toEqual(['g1', 'g2', 'g3']);
        expect(parts('A {{g1}} b')).toEqual([
            { kind: 'text', text: 'A ' },
            { kind: 'gap', id: 'g1' },
            { kind: 'text', text: ' b' },
        ]);
    });

    it('labels each gap and is complete only when all are filled', () => {
        render(<Harness exercise={fillGap()} />);

        fireEvent.change(screen.getByRole('textbox', { name: 'Gap 1 of 3' }), {
            target: { value: 'is' },
        });
        fireEvent.change(screen.getByRole('textbox', { name: 'Gap 2 of 3' }), {
            target: { value: '  ' },
        });
        fireEvent.change(screen.getByRole('textbox', { name: 'Gap 3 of 3' }), {
            target: { value: 'are' },
        });

        expect(complete()).toBe('false');

        fireEvent.change(screen.getByRole('textbox', { name: 'Gap 2 of 3' }), {
            target: { value: 'am' },
        });

        expect(complete()).toBe('true');
    });

    it('marks each gap and names the expected text of a wrong one', () => {
        render(
            <Harness
                exercise={fillGap()}
                result={graded(67, {
                    items: [
                        { id: 'g1', correct: true, expected: 'is' },
                        { id: 'g2', correct: false, expected: 'am' },
                        { id: 'g3', correct: true, expected: 'are' },
                    ],
                })}
            />,
        );

        expect(
            screen.getByRole('textbox', { name: 'Gap 1 of 3' }),
        ).toHaveAttribute('readonly');
        expect(screen.getAllByText('Right')).toHaveLength(2);
        expect(screen.getByText('Wrong')).toBeInTheDocument();
        expect(screen.getByText('Expected: am')).toBeInTheDocument();
    });
});

describe('transformation', () => {
    it('shows the sentence and keyword and counts words without blocking', () => {
        render(<Harness exercise={transformation()} />);

        expect(screen.getByText('I am not from Lima.')).toBeInTheDocument();
        expect(screen.getByText("aren't")).toBeInTheDocument();

        const input = screen.getByRole('textbox', { name: 'Your sentence' });
        fireEvent.change(input, {
            target: { value: "I aren't from Lima at all" },
        });

        expect(input).toHaveAccessibleDescription('6 of 5 words');
        expect(complete()).toBe('true');
    });
});

describe('dictation', () => {
    it('counts plays in the browser and stops at the limit', async () => {
        const play = vi
            .spyOn(HTMLMediaElement.prototype, 'play')
            .mockResolvedValue();
        render(
            <Harness
                exercise={dictation()}
                audioUrl="/exercises/a1.u01.l01.e04/audio"
            />,
        );

        const button = screen.getByRole('button', { name: 'Play the audio' });
        expect(screen.getByText('2 plays left')).toBeInTheDocument();

        await act(async () => fireEvent.click(button));
        expect(screen.getByText('1 play left')).toBeInTheDocument();

        await act(async () => fireEvent.click(button));
        expect(screen.getByText('No plays left')).toBeInTheDocument();
        expect(button).toBeDisabled();
        expect(play).toHaveBeenCalledTimes(2);
        expect(document.querySelector('audio')).toHaveAttribute(
            'preload',
            'none',
        );
    });

    it('is complete once something is typed', () => {
        render(<Harness exercise={dictation()} audioUrl="/a.mp3" />);

        fireEvent.change(
            screen.getByRole('textbox', { name: 'What you hear' }),
            { target: { value: 'hello' } },
        );

        expect(complete()).toBe('true');
    });

    it('lists the reference word by word once graded', () => {
        render(
            <Harness
                exercise={dictation()}
                audioUrl="/a.mp3"
                result={graded(50, {
                    items: [
                        { id: 'w1', correct: true, expected: 'Hello' },
                        { id: 'w2', correct: false, expected: 'there' },
                    ],
                })}
            />,
        );

        const list = screen.getByRole('list');
        expect(within(list).getByText('Hello')).toBeInTheDocument();
        expect(within(list).getByText('there')).toBeInTheDocument();
        expect(within(list).getByText('Wrong')).toBeInTheDocument();
    });
});
