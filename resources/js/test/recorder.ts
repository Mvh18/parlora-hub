/*
 * Stand-ins for the recording APIs, which jsdom lacks. `installRecorder()`
 * puts them in place; `vi.unstubAllGlobals()` takes them away.
 */
import { vi } from 'vite-plus/test';

export class FakeMediaRecorder extends EventTarget {
    static instances: FakeMediaRecorder[] = [];
    static supported: string[] = [];
    /** Bytes handed over on stop; 0 is a microphone that gave nothing. */
    static size = 4;

    static isTypeSupported = (type: string) =>
        FakeMediaRecorder.supported.includes(type);

    state: 'inactive' | 'recording' = 'inactive';
    readonly mimeType: string;

    constructor(
        readonly stream: MediaStream,
        options?: { mimeType?: string },
    ) {
        super();
        this.mimeType = options?.mimeType ?? '';
        FakeMediaRecorder.instances.push(this);
    }

    start() {
        this.state = 'recording';
    }

    /** As in browsers, the data and the stop event arrive later. */
    stop() {
        this.state = 'inactive';
        const data = new Blob(['x'.repeat(FakeMediaRecorder.size)]);
        queueMicrotask(() => {
            this.dispatchEvent(
                Object.assign(new Event('dataavailable'), { data }),
            );
            this.dispatchEvent(new Event('stop'));
        });
    }
}

export function installRecorder() {
    FakeMediaRecorder.instances = [];
    FakeMediaRecorder.supported = ['audio/webm;codecs=opus', 'audio/webm'];
    FakeMediaRecorder.size = 4;

    const track = { stop: vi.fn() };
    const stream = { getTracks: () => [track] } as unknown as MediaStream;
    const getUserMedia = vi.fn().mockResolvedValue(stream);
    let urls = 0;
    const createObjectURL = vi.fn(() => `blob:recording-${++urls}`);
    const revokeObjectURL = vi.fn();

    vi.stubGlobal('MediaRecorder', FakeMediaRecorder);
    vi.stubGlobal(
        'navigator',
        Object.create(navigator, {
            mediaDevices: { value: { getUserMedia } },
        }),
    );
    vi.stubGlobal(
        'URL',
        Object.assign(class extends URL {}, {
            createObjectURL,
            revokeObjectURL,
        }),
    );

    return { track, stream, getUserMedia, createObjectURL, revokeObjectURL };
}
