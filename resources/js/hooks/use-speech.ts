import { useCallback, useEffect, useRef, useState } from 'react';

export type UseSpeechReturn = {
    /** True once the browser offers speech synthesis and an English voice. */
    supported: boolean;
    /** Speaks the text, cancelling whatever is being spoken. */
    speak: (text: string) => void;
};

/** Normalises a BCP 47 tag ("en_us", "EN-us") to "en-US" style for matching. */
function normaliseLang(lang: string): string {
    const [language = '', region = ''] = lang.replace('_', '-').split('-');

    return region === ''
        ? language.toLowerCase()
        : `${language.toLowerCase()}-${region.toUpperCase()}`;
}

/**
 * The course is American English: the first en-US voice wins, then en-GB,
 * then any other English voice. Matching uses `lang`, never voice names.
 */
export function pickVoice(
    voices: readonly SpeechSynthesisVoice[],
): SpeechSynthesisVoice | null {
    const byLang = (wanted: (lang: string) => boolean) =>
        voices.find((voice) => wanted(normaliseLang(voice.lang))) ?? null;

    return (
        byLang((lang) => lang === 'en-US') ??
        byLang((lang) => lang === 'en-GB') ??
        byLang((lang) => lang === 'en' || lang.startsWith('en-'))
    );
}

function synthesis(): SpeechSynthesis | null {
    if (
        typeof window === 'undefined' ||
        !('speechSynthesis' in window) ||
        typeof window.SpeechSynthesisUtterance !== 'function'
    ) {
        return null;
    }

    return window.speechSynthesis;
}

/**
 * Browser speech synthesis for short texts (a term or an example). Voices
 * load asynchronously, so the hook listens to `voiceschanged` and reports
 * `supported` only once an English voice is available.
 */
export function useSpeech(): UseSpeechReturn {
    const [voice, setVoice] = useState<SpeechSynthesisVoice | null>(null);
    const spoke = useRef(false);

    useEffect(() => {
        const synth = synthesis();

        if (synth === null) {
            return;
        }

        const update = () => setVoice(pickVoice(synth.getVoices()));

        update();
        synth.addEventListener('voiceschanged', update);

        return () => {
            synth.removeEventListener('voiceschanged', update);

            // Leaving the page stops what this page started speaking.
            if (spoke.current) {
                synth.cancel();
            }
        };
    }, []);

    const speak = useCallback(
        (text: string) => {
            const synth = synthesis();

            if (synth === null || voice === null) {
                return;
            }

            synth.cancel();

            const utterance = new SpeechSynthesisUtterance(text);
            utterance.voice = voice;
            utterance.lang = voice.lang;
            synth.speak(utterance);
            spoke.current = true;
        },
        [voice],
    );

    return { supported: voice !== null, speak };
}
