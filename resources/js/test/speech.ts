/*
 * A stand-in for the Web Speech API, which jsdom lacks:
 *
 *     const speech = installSpeech([voice('en-US')]);
 *     ...
 *     speech.uninstall();
 *
 * `setVoices()` replaces the voice list and fires `voiceschanged`, as browsers
 * do when their voices finish loading.
 */
import { vi } from 'vite-plus/test';

export class FakeUtterance {
    text: string;
    voice: SpeechSynthesisVoice | null = null;
    lang = '';

    constructor(text: string) {
        this.text = text;
    }
}

export function voice(lang: string, name = `Voice ${lang}`) {
    return {
        lang,
        name,
        default: false,
        localService: true,
        voiceURI: name,
    } as SpeechSynthesisVoice;
}

export function installSpeech(initial: SpeechSynthesisVoice[] = []) {
    let voices = initial;
    const events = new EventTarget();

    const synth = {
        getVoices: () => voices,
        speak: vi.fn(),
        cancel: vi.fn(),
        addEventListener: events.addEventListener.bind(events),
        removeEventListener: events.removeEventListener.bind(events),
    };

    Object.defineProperty(window, 'speechSynthesis', {
        configurable: true,
        value: synth,
    });
    Object.defineProperty(window, 'SpeechSynthesisUtterance', {
        configurable: true,
        writable: true,
        value: FakeUtterance,
    });

    return {
        synth,
        setVoices(next: SpeechSynthesisVoice[]) {
            voices = next;
            events.dispatchEvent(new Event('voiceschanged'));
        },
        /** The utterances passed to speak(), in order. */
        spoken: () =>
            synth.speak.mock.calls.map(
                ([utterance]) => utterance as FakeUtterance,
            ),
        uninstall: uninstallSpeech,
    };
}

export function uninstallSpeech() {
    Reflect.deleteProperty(window, 'speechSynthesis');
    Reflect.deleteProperty(window, 'SpeechSynthesisUtterance');
}
