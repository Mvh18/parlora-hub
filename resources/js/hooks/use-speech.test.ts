import { act, renderHook } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vite-plus/test';
import { pickVoice, useSpeech } from '@/hooks/use-speech';
import { installSpeech, uninstallSpeech, voice } from '@/test/speech';

afterEach(() => {
    uninstallSpeech();
});

describe('pickVoice()', () => {
    it('prefers en-US over en-GB', () => {
        const picked = pickVoice([
            voice('fr-FR'),
            voice('en-GB'),
            voice('en-US'),
        ]);

        expect(picked?.lang).toBe('en-US');
    });

    it('prefers en-GB over other English voices', () => {
        const picked = pickVoice([voice('en-AU'), voice('en-GB')]);

        expect(picked?.lang).toBe('en-GB');
    });

    it('falls back to any en-* voice', () => {
        expect(pickVoice([voice('es-ES'), voice('en-IN')])?.lang).toBe('en-IN');
    });

    it('matches tags written with underscores or another case', () => {
        expect(pickVoice([voice('en_GB'), voice('EN_us')])?.lang).toBe('EN_us');
    });

    it('finds nothing without an English voice', () => {
        expect(pickVoice([voice('es-ES'), voice('eng-XX')])).toBeNull();
        expect(pickVoice([])).toBeNull();
    });
});

describe('useSpeech()', () => {
    it('is unsupported when the browser has no speech synthesis', () => {
        const { result } = renderHook(() => useSpeech());

        expect(result.current.supported).toBe(false);
        expect(() => result.current.speak('hello')).not.toThrow();
    });

    it('is unsupported when no voice is English', () => {
        const speech = installSpeech([voice('es-ES'), voice('fr-FR')]);
        const { result } = renderHook(() => useSpeech());

        expect(result.current.supported).toBe(false);

        result.current.speak('hello');
        expect(speech.synth.speak).not.toHaveBeenCalled();
    });

    it('speaks with the en-US voice when en-GB is also offered', () => {
        const speech = installSpeech([voice('en-GB'), voice('en-US')]);
        const { result } = renderHook(() => useSpeech());

        expect(result.current.supported).toBe(true);

        act(() => result.current.speak('hello'));

        const [utterance] = speech.spoken();
        expect(utterance?.text).toBe('hello');
        expect(utterance?.voice?.lang).toBe('en-US');
        expect(utterance?.lang).toBe('en-US');
    });

    it('becomes supported when voices arrive late through voiceschanged', () => {
        const speech = installSpeech([]);
        const { result } = renderHook(() => useSpeech());

        expect(result.current.supported).toBe(false);

        act(() => speech.setVoices([voice('en-US')]));

        expect(result.current.supported).toBe(true);
    });

    it('cancels the current utterance before speaking a new one', () => {
        const speech = installSpeech([voice('en-US')]);
        const { result } = renderHook(() => useSpeech());

        act(() => result.current.speak('first'));
        act(() => result.current.speak('second'));

        expect(speech.synth.cancel).toHaveBeenCalledTimes(2);
        expect(speech.synth.cancel.mock.invocationCallOrder[1]).toBeLessThan(
            speech.synth.speak.mock.invocationCallOrder[1] ?? 0,
        );
        expect(speech.spoken().map((utterance) => utterance.text)).toEqual([
            'first',
            'second',
        ]);
    });

    it('stops speaking and listening when it unmounts', () => {
        const speech = installSpeech([voice('en-US')]);
        const { result, unmount } = renderHook(() => useSpeech());

        act(() => result.current.speak('hello'));
        unmount();

        expect(speech.synth.cancel).toHaveBeenCalledTimes(2);
        expect(() => speech.setVoices([voice('en-GB')])).not.toThrow();
    });
});
