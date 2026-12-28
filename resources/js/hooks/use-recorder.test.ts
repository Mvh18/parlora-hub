import { act, renderHook } from '@testing-library/react';
import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';
import { pickRecordingType, useRecorder } from '@/hooks/use-recorder';
import { FakeMediaRecorder, installRecorder } from '@/test/recorder';

let browser: ReturnType<typeof installRecorder>;

beforeEach(() => {
    vi.useFakeTimers();
    browser = installRecorder();
});

afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
});

const refusal = (name: string) =>
    Object.assign(new Error('no microphone'), { name });

async function recording(maxSeconds = 60) {
    const hook = renderHook(() => useRecorder(maxSeconds));
    await act(() => hook.result.current.start());

    return hook;
}

const pass = (seconds: number) =>
    act(() => vi.advanceTimersByTimeAsync(seconds * 1000));

describe('the recording type', () => {
    it.each([
        [
            ['audio/ogg;codecs=opus', 'audio/webm', 'audio/webm;codecs=opus'],
            'audio/webm;codecs=opus',
        ],
        [['audio/mp4', 'audio/webm'], 'audio/webm'],
        [['audio/mp4;codecs=mp4a.40.2'], 'audio/mp4;codecs=mp4a.40.2'],
        [['audio/ogg;codecs=opus', 'audio/mp4'], 'audio/mp4'],
        [['audio/ogg;codecs=opus'], 'audio/ogg;codecs=opus'],
        [[], undefined],
    ])('of %j is %s', (supported, type) => {
        FakeMediaRecorder.supported = supported;

        expect(pickRecordingType()).toBe(type);
    });

    it('is left to the browser when it cannot be asked', async () => {
        vi.stubGlobal(
            'MediaRecorder',
            Object.assign(class extends FakeMediaRecorder {}, {
                isTypeSupported: undefined,
            }),
        );

        const { result } = await recording();

        expect(result.current.state).toBe('recording');
        expect(FakeMediaRecorder.instances[0]?.mimeType).toBe('');
    });
});

describe('recording', () => {
    it('asks for the microphone only on start', async () => {
        const { result } = renderHook(() => useRecorder(60));

        expect(result.current.state).toBe('idle');
        expect(browser.getUserMedia).not.toHaveBeenCalled();

        await act(() => result.current.start());

        expect(browser.getUserMedia).toHaveBeenCalledExactlyOnceWith({
            audio: true,
        });
        expect(result.current.state).toBe('recording');
    });

    it('ignores a second start while one is in progress', async () => {
        const { result } = await recording();

        await act(() => result.current.start());

        expect(browser.getUserMedia).toHaveBeenCalledTimes(1);
    });

    it('counts the seconds and keeps the recording on stop', async () => {
        const { result } = await recording();

        await pass(3.5);
        expect(result.current.elapsed).toBe(3);

        await act(async () => result.current.stop());

        expect(result.current.state).toBe('recorded');
        expect(result.current.elapsed).toBe(3);
        expect(result.current.recording?.url).toBe('blob:recording-1');
        expect(result.current.recording?.blob.size).toBe(4);
        expect(result.current.recording?.blob.type).toBe(
            'audio/webm;codecs=opus',
        );
        expect(browser.track.stop).toHaveBeenCalled();
    });

    it('stops by itself at the limit', async () => {
        const { result } = await recording(60);

        await pass(59);
        expect(result.current.state).toBe('recording');
        expect(browser.track.stop).not.toHaveBeenCalled();

        await pass(1);
        expect(result.current.state).toBe('recorded');
        expect(result.current.elapsed).toBe(60);
        expect(browser.track.stop).toHaveBeenCalled();
    });

    it('keeps what was recorded when the microphone goes away', async () => {
        const { result } = await recording();

        await act(async () => FakeMediaRecorder.instances[0]?.stop());

        expect(result.current.state).toBe('recorded');
        await pass(5);
        expect(result.current.elapsed).toBe(0);
    });

    it('drops the earlier recording when it starts again', async () => {
        const { result } = await recording();
        await act(async () => result.current.stop());

        await act(() => result.current.start());

        expect(browser.revokeObjectURL).toHaveBeenCalledExactlyOnceWith(
            'blob:recording-1',
        );
        expect(result.current.recording).toBeNull();
        expect(result.current.state).toBe('recording');
    });
});

describe('leaving a recording', () => {
    it('turns the microphone off and keeps nothing on cancel', async () => {
        const { result } = await recording();
        await pass(2);

        await act(async () => result.current.cancel());

        expect(browser.track.stop).toHaveBeenCalled();
        expect(result.current).toMatchObject({
            state: 'idle',
            elapsed: 0,
            recording: null,
        });
        expect(browser.createObjectURL).not.toHaveBeenCalled();
    });

    it('revokes the object URL when a kept recording is cancelled', async () => {
        const { result } = await recording();
        await act(async () => result.current.stop());

        act(() => result.current.cancel());

        expect(browser.revokeObjectURL).toHaveBeenCalledWith(
            'blob:recording-1',
        );
        expect(result.current.state).toBe('idle');
    });

    it('turns the microphone off on unmount', async () => {
        const { unmount } = await recording();

        unmount();
        await vi.advanceTimersByTimeAsync(0);

        expect(browser.track.stop).toHaveBeenCalled();
        expect(browser.createObjectURL).not.toHaveBeenCalled();
    });

    it('revokes the object URL on unmount', async () => {
        const { result, unmount } = await recording();
        await act(async () => result.current.stop());

        unmount();

        expect(browser.revokeObjectURL).toHaveBeenCalledWith(
            'blob:recording-1',
        );
    });

    it('turns off a microphone granted after leaving', async () => {
        let grant: (stream: MediaStream) => void = () => {};
        browser.getUserMedia.mockReturnValue(
            new Promise<MediaStream>((resolve) => {
                grant = resolve;
            }),
        );
        const { result, unmount } = renderHook(() => useRecorder(60));
        act(() => void result.current.start());
        expect(result.current.state).toBe('requesting');

        unmount();
        grant(browser.stream);
        await vi.advanceTimersByTimeAsync(0);

        expect(browser.track.stop).toHaveBeenCalled();
        expect(FakeMediaRecorder.instances).toHaveLength(0);
    });
});

describe('a microphone that cannot be used', () => {
    it.each([
        ['NotAllowedError', 'denied'],
        ['SecurityError', 'denied'],
        ['NotFoundError', 'failed'],
        ['NotReadableError', 'failed'],
    ])('reports %s as %s and can start again', async (name, state) => {
        browser.getUserMedia.mockRejectedValueOnce(refusal(name));

        const { result } = await recording();
        expect(result.current.state).toBe(state);

        await act(() => result.current.start());
        expect(result.current.state).toBe('recording');
    });

    it('fails and turns off the microphone when the recorder cannot start', async () => {
        vi.spyOn(FakeMediaRecorder.prototype, 'start').mockImplementationOnce(
            () => {
                throw new Error('NotSupportedError');
            },
        );

        const { result } = await recording();

        expect(result.current.state).toBe('failed');
        expect(browser.track.stop).toHaveBeenCalled();
    });

    it('fails when nothing was recorded', async () => {
        FakeMediaRecorder.size = 0;
        const { result } = await recording();

        await act(async () => result.current.stop());

        expect(result.current.state).toBe('failed');
        expect(result.current.recording).toBeNull();
    });

    it('is unsupported without MediaRecorder', async () => {
        vi.stubGlobal('MediaRecorder', undefined);

        const { result } = await recording();

        expect(result.current.state).toBe('unsupported');
        expect(browser.getUserMedia).not.toHaveBeenCalled();
    });

    it('is unsupported without mediaDevices, as over plain HTTP', async () => {
        vi.stubGlobal(
            'navigator',
            Object.create(navigator, { mediaDevices: { value: undefined } }),
        );

        const { result } = await recording();

        expect(result.current.state).toBe('unsupported');
    });
});
