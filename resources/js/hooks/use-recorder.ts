import {
    useCallback,
    useEffect,
    useRef,
    useState,
    useSyncExternalStore,
} from 'react';

/**
 * `denied` is the learner's (or the browser's) refusal; `failed` is a
 * microphone that is missing, busy or gave no sound; `unsupported` is a
 * browser or an insecure page that cannot record at all.
 */
export type RecorderState =
    | 'idle'
    | 'requesting'
    | 'recording'
    | 'recorded'
    | 'denied'
    | 'failed'
    | 'unsupported';

export type Recording = {
    blob: Blob;
    /** An object URL to listen back; revoked with the recording. */
    url: string;
};

export type UseRecorderReturn = {
    state: RecorderState;
    /** Whole seconds recorded, up to the limit. */
    elapsed: number;
    recording: Recording | null;
    /** Asks for the microphone and records, dropping any earlier recording. */
    start: () => Promise<void>;
    /** Ends the recording and keeps it. */
    stop: () => void;
    /** Ends the recording, if any, and drops it. */
    cancel: () => void;
};

/** In order of preference: browsers differ, and older Safari only does MP4. */
const RECORDING_TYPES = [
    'audio/webm;codecs=opus',
    'audio/webm',
    'audio/mp4;codecs=mp4a.40.2',
    'audio/mp4',
    'audio/ogg;codecs=opus',
];

const CHUNK_MS = 1000;
const TICK_MS = 200;

/** One take, from asking for the microphone until it is kept or dropped. */
type Take = {
    stream: MediaStream | null;
    recorder: MediaRecorder | null;
    timer: ReturnType<typeof setInterval> | undefined;
};

/** The first type the browser records; undefined leaves it to the browser. */
export function pickRecordingType(): string | undefined {
    if (typeof MediaRecorder.isTypeSupported !== 'function') {
        return undefined;
    }

    return RECORDING_TYPES.find((type) => MediaRecorder.isTypeSupported(type));
}

/** `mediaDevices` only exists in a secure context: HTTPS or localhost. */
function canRecord(): boolean {
    return (
        typeof MediaRecorder === 'function' &&
        typeof navigator.mediaDevices?.getUserMedia === 'function'
    );
}

const neverChanges = () => () => {};

function isRefusal(error: unknown): boolean {
    const name = (error as { name?: unknown } | null)?.name;

    return name === 'NotAllowedError' || name === 'SecurityError';
}

/** Turns the microphone off, whatever point the take had reached. */
function release(take: Take): void {
    clearInterval(take.timer);

    if (take.recorder !== null && take.recorder.state !== 'inactive') {
        take.recorder.stop();
    }

    take.stream?.getTracks().forEach((track) => track.stop());
}

/**
 * Records the microphone with MediaRecorder: the only module that touches
 * the recording APIs. The microphone is asked for on `start` alone, and
 * every track stops on stop, at `maxSeconds`, on cancel and on unmount.
 */
export function useRecorder(maxSeconds: number): UseRecorderReturn {
    const supported = useSyncExternalStore(neverChanges, canRecord, () => true);
    const [state, setState] = useState<RecorderState>('idle');
    const [elapsed, setElapsed] = useState(0);
    const [recording, setRecording] = useState<Recording | null>(null);
    // The take in progress; a take that is no longer here was dropped.
    const current = useRef<Take | null>(null);
    const url = useRef<string | null>(null);

    /** Drops the take in progress and the kept recording. */
    const discard = useCallback(() => {
        const take = current.current;
        current.current = null;

        if (take !== null) {
            release(take);
        }

        if (url.current !== null) {
            URL.revokeObjectURL(url.current);
            url.current = null;
        }
    }, []);

    useEffect(() => discard, [discard]);

    const cancel = useCallback(() => {
        discard();
        setRecording(null);
        setElapsed(0);
        setState('idle');
    }, [discard]);

    const stop = useCallback(() => {
        // The recorder's stop event keeps the recording.
        if (current.current !== null && current.current.recorder !== null) {
            release(current.current);
        }
    }, []);

    const start = useCallback(async () => {
        if (!canRecord() || current.current !== null) {
            return;
        }

        discard();
        const take: Take = { stream: null, recorder: null, timer: undefined };
        current.current = take;
        setRecording(null);
        setElapsed(0);
        setState('requesting');

        const fail = (reason: 'denied' | 'failed') => {
            release(take);

            if (current.current === take) {
                current.current = null;
                setState(reason);
            }
        };

        try {
            take.stream = await navigator.mediaDevices.getUserMedia({
                audio: true,
            });
        } catch (error) {
            fail(isRefusal(error) ? 'denied' : 'failed');

            return;
        }

        // Cancelled or left while the browser was asking.
        if (current.current !== take) {
            release(take);

            return;
        }

        try {
            const type = pickRecordingType();
            const recorder = new MediaRecorder(
                take.stream,
                type === undefined ? undefined : { mimeType: type },
            );
            const chunks: Blob[] = [];

            recorder.addEventListener('dataavailable', ({ data }) => {
                if (data.size > 0) {
                    chunks.push(data);
                }
            });
            // Also fires by itself when the microphone is unplugged.
            recorder.addEventListener('stop', () => {
                if (current.current !== take) {
                    return;
                }

                if (chunks.length === 0) {
                    fail('failed');

                    return;
                }

                release(take);
                current.current = null;
                const blob = new Blob(chunks, {
                    type: recorder.mimeType || type,
                });
                url.current = URL.createObjectURL(blob);
                setRecording({ blob, url: url.current });
                setState('recorded');
            });

            recorder.start(CHUNK_MS);
            take.recorder = recorder;
        } catch {
            fail('failed');

            return;
        }

        const startedAt = performance.now();
        take.timer = setInterval(() => {
            const seconds = Math.floor((performance.now() - startedAt) / 1000);
            setElapsed(Math.min(seconds, maxSeconds));

            if (seconds >= maxSeconds) {
                stop();
            }
        }, TICK_MS);
        setState('recording');
    }, [discard, maxSeconds, stop]);

    return {
        state: supported ? state : 'unsupported',
        elapsed,
        recording,
        start,
        stop,
        cancel,
    };
}
