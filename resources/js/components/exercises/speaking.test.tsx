import { act, fireEvent, render, screen } from '@testing-library/react';
import { useState } from 'react';
import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';
import { answerTypeOf } from '@/components/exercises/answer-types';
import { clock, SpeakingAnswer } from '@/components/exercises/speaking';
import { speaking } from '@/test/exercises';
import { installRecorder } from '@/test/recorder';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

let browser: ReturnType<typeof installRecorder>;

beforeEach(() => {
    vi.useFakeTimers();
    browser = installRecorder();
});

afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
});

const exercise = speaking();

function Harness({
    onChange,
    prepSeconds = 30,
    audioMaxKb = 10240,
}: {
    onChange?: (audio: Blob | null) => void;
    prepSeconds?: number;
    audioMaxKb?: number;
}) {
    const [value, setValue] = useState<{ audio: Blob | null }>({ audio: null });

    return (
        <>
            <h2 id="prompt">{exercise.prompt}</h2>
            <SpeakingAnswer
                exercise={speaking({
                    content: { ...exercise.content, prep_seconds: prepSeconds },
                })}
                value={value}
                onChange={(next) => {
                    setValue(next);
                    onChange?.(next.audio);
                }}
                result={null}
                labelledBy="prompt"
                audioUrl={null}
                audioMaxKb={audioMaxKb}
            />
        </>
    );
}

const button = (name: string) => screen.getByRole('button', { name });

const click = (name: string) =>
    act(async () => {
        fireEvent.click(button(name));
    });

const pass = (seconds: number) =>
    act(() => vi.advanceTimersByTimeAsync(seconds * 1000));

describe('preparing', () => {
    it('shows the task and counts down', async () => {
        render(<Harness />);

        expect(
            screen.getByText('Introduce yourself in three sentences.'),
        ).toBeInTheDocument();
        expect(screen.getByRole('timer')).toHaveTextContent('0:30');

        await pass(12);

        expect(screen.getByRole('timer')).toHaveTextContent('0:18');
    });

    it('waits for the learner when the countdown ends', async () => {
        render(<Harness />);

        await pass(31);

        expect(screen.queryByRole('timer')).not.toBeInTheDocument();
        expect(screen.getByRole('status')).toHaveTextContent(
            'Ready when you are',
        );
        expect(button('Start recording')).toBeInTheDocument();
        expect(browser.getUserMedia).not.toHaveBeenCalled();
    });

    it('has no countdown without preparation time', () => {
        render(<Harness prepSeconds={0} />);

        expect(screen.queryByRole('timer')).not.toBeInTheDocument();
        expect(button('Start recording')).toBeInTheDocument();
    });
});

describe('recording', () => {
    it('shows the elapsed time against the limit, with focus on Stop', async () => {
        render(<Harness />);

        await click('Start recording now');
        await pass(42);

        expect(screen.getByRole('status')).toHaveTextContent('Recording');
        expect(screen.getByRole('timer')).toHaveTextContent('0:42 / 1:00');
        expect(button('Stop recording')).toHaveFocus();
    });

    it('offers to listen back once stopped and hands over the audio', async () => {
        const onChange = vi.fn();
        render(<Harness onChange={onChange} />);

        await click('Start recording now');
        await pass(42);
        await click('Stop recording');

        expect(
            screen.getByRole('heading', { name: 'Your recording · 0:42' }),
        ).toHaveFocus();
        expect(screen.getByLabelText('Your recording')).toHaveAttribute(
            'src',
            'blob:recording-1',
        );
        expect(onChange).toHaveBeenCalledExactlyOnceWith(expect.any(Blob));
    });

    it('stops by itself at the limit', async () => {
        render(<Harness />);

        await click('Start recording now');
        await pass(60);

        expect(
            screen.getByRole('heading', { name: 'Your recording · 1:00' }),
        ).toBeInTheDocument();
        expect(browser.track.stop).toHaveBeenCalled();
    });

    it('records again without preparing, dropping the first take', async () => {
        const onChange = vi.fn();
        render(<Harness onChange={onChange} />);
        await click('Start recording now');
        await click('Stop recording');

        await click('Record again');

        expect(onChange).toHaveBeenLastCalledWith(null);
        expect(screen.getByRole('timer')).toHaveTextContent('0:00 / 1:00');
    });

    it('goes back to Start on Cancel', async () => {
        const onChange = vi.fn();
        render(<Harness onChange={onChange} />);
        await click('Start recording now');

        await click('Cancel');

        expect(button('Start recording')).toHaveFocus();
        expect(browser.track.stop).toHaveBeenCalled();
        expect(onChange).not.toHaveBeenCalled();
    });
});

describe('what cannot be recorded', () => {
    it('explains a denied microphone and lets the learner start again', async () => {
        browser.getUserMedia.mockRejectedValueOnce(
            Object.assign(new Error('denied'), { name: 'NotAllowedError' }),
        );
        render(<Harness />);

        await click('Start recording now');

        expect(screen.getByRole('alert')).toHaveTextContent(
            "Hub can't use your microphone",
        );

        await click('Start recording');

        expect(screen.queryByRole('alert')).not.toBeInTheDocument();
        expect(button('Stop recording')).toBeInTheDocument();
    });

    it('explains a microphone that does not work', async () => {
        browser.getUserMedia.mockRejectedValueOnce(
            Object.assign(new Error('none'), { name: 'NotFoundError' }),
        );
        render(<Harness />);

        await click('Start recording now');

        expect(screen.getByRole('alert')).toHaveTextContent(
            "We couldn't record your voice",
        );
    });

    it('says so when the browser cannot record, with nothing to press', () => {
        vi.stubGlobal('MediaRecorder', undefined);
        render(<Harness />);

        expect(screen.getByRole('alert')).toHaveTextContent(
            "This browser can't record here",
        );
        expect(screen.queryByRole('button')).not.toBeInTheDocument();
    });

    it('never hands over a recording above the size limit', async () => {
        const onChange = vi.fn();
        render(<Harness onChange={onChange} audioMaxKb={0} />);

        await click('Start recording now');
        await click('Stop recording');

        expect(screen.getByRole('alert')).toHaveTextContent(
            'This recording is too large',
        );
        expect(button('Record again')).toBeInTheDocument();
        expect(onChange).not.toHaveBeenCalled();
    });
});

describe('the answer', () => {
    it('is complete with a recording only', () => {
        const { empty, isComplete } = answerTypeOf(exercise);

        expect(isComplete(exercise.content, empty(exercise.content))).toBe(
            false,
        );
        expect(isComplete(exercise.content, { audio: new Blob(['x']) })).toBe(
            true,
        );
    });

    it('shows seconds as a clock', () => {
        expect([0, 9, 60, 125].map(clock)).toEqual([
            '0:00',
            '0:09',
            '1:00',
            '2:05',
        ]);
    });
});
