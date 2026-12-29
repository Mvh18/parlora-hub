import { fireEvent, render, screen, within } from '@testing-library/react';
import { useState } from 'react';
import { describe, expect, it, vi } from 'vite-plus/test';
import {
    isScored,
    rubricTotal,
    SelfAssessment,
} from '@/components/exercises/self-assessment';
import type { RubricPoints } from '@/components/exercises/self-assessment';
import { assessmentStep } from '@/test/exercises';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

function Harness({
    answer = 'I am Ana.',
    recordingUrl = null,
    saved = false,
    locale = 'en',
    initial = {},
}: {
    answer?: string | null;
    recordingUrl?: string | null;
    saved?: boolean;
    locale?: string;
    initial?: RubricPoints;
}) {
    const [points, setPoints] = useState<RubricPoints>(initial);

    return (
        <SelfAssessment
            task="Introduce yourself."
            answer={answer}
            recordingUrl={recordingUrl}
            step={assessmentStep()}
            points={points}
            onChange={setPoints}
            saved={saved}
            locale={locale}
            titleRef={null}
            titleId="score-title"
        />
    );
}

describe('self-assessment', () => {
    it('shows the answer next to the model answer', () => {
        render(<Harness />);

        expect(
            screen.getByRole('region', { name: 'Your answer' }),
        ).toHaveTextContent('I am Ana.');
        expect(
            screen.getByRole('region', { name: 'Model answer' }),
        ).toHaveTextContent('Hi! My name is Carla.');
    });

    it('plays a recording as the answer', () => {
        render(
            <Harness answer={null} recordingUrl="/exercise-attempts/8/audio" />,
        );

        const answer = screen.getByRole('region', { name: 'Your answer' });
        expect(within(answer).getByLabelText('Your recording')).toHaveAttribute(
            'src',
            '/exercise-attempts/8/audio',
        );
        expect(answer).not.toHaveTextContent('Your answer is saved');
    });

    it('says the answer is saved when a pending one is resumed', () => {
        render(<Harness answer={null} />);

        expect(
            screen.getByRole('region', { name: 'Your answer' }),
        ).toHaveTextContent('Your answer is saved');
    });

    it('offers 0 to the maximum per criterion and keeps a running total', () => {
        render(<Harness />);

        const content = screen.getByRole('group', {
            name: 'I answered the whole task.',
        });
        const scores = within(content).getAllByRole('radio');

        expect(scores.map((score) => score.getAttribute('value'))).toEqual([
            '0',
            '1',
            '2',
            '3',
            '4',
        ]);
        expect(screen.getByText('0 of 10')).toBeInTheDocument();

        fireEvent.click(within(content).getByRole('radio', { name: '4' }));
        fireEvent.click(
            within(
                screen.getByRole('group', { name: 'My verbs are right.' }),
            ).getByRole('radio', { name: '3' }),
        );

        expect(screen.getByText('7 of 10')).toBeInTheDocument();
    });

    it('describes criteria in the theory language, or in English', () => {
        render(<Harness locale="es" />);

        expect(
            screen.getByRole('group', { name: 'Respondí toda la tarea.' }),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('group', { name: 'My verbs are right.' }),
        ).toBeInTheDocument();
    });

    it('turns read-only once saved and explains the 80% rule', () => {
        render(<Harness saved initial={{ content: 4 }} />);

        expect(
            screen.getByRole('heading', { name: 'Score saved' }),
        ).toBeInTheDocument();
        expect(
            screen.getByText(/does not count towards the 80%/),
        ).toBeInTheDocument();
        screen
            .getAllByRole('radio')
            .forEach((score) => expect(score).toBeDisabled());
    });

    it('counts a 0 as scored and a missing criterion as not', () => {
        const { rubric } = assessmentStep();
        const points = { content: 0, grammar: 0, organization: 0 };

        expect(isScored(rubric, points)).toBe(false);
        expect(isScored(rubric, { ...points, mechanics: 0 })).toBe(true);
        expect(rubricTotal(rubric, { content: 4, grammar: 3 })).toEqual({
            points: 7,
            total: 10,
        });
    });
});
