import { ref, onBeforeUnmount } from 'vue';
import api from '../Services/api';
import { useTrans } from './useTrans';

/** Recording formats in order of preference; the first one the browser supports is used. */
const MIME_CANDIDATES = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];

/** The server accepts about 60 s of speech; stop on our side first. */
export const MAX_RECORDING_SECONDS = 60;

/** Shorter recordings are almost always an accidental tap. */
const MIN_RECORDING_MS = 600;

/**
 * ERP Copilot (experimental): voice question → text. Records with MediaRecorder, sends the clip to
 * POST /copilot/transcribe, and hands the text back for the user to review before asking.
 * Nothing is sent automatically and the audio is not kept anywhere.
 *
 * state: 'idle' | 'recording' | 'transcribing'
 */
export function useVoiceInput(onText) {
    const { t } = useTrans();
    const state = ref('idle');
    const seconds = ref(0);
    const error = ref('');

    const isSupported =
        typeof window !== 'undefined' &&
        typeof window.MediaRecorder !== 'undefined' &&
        Boolean(navigator.mediaDevices?.getUserMedia);

    let recorder = null;
    let stream = null;
    let chunks = [];
    let timer = null;
    let startedAt = 0;
    let cancelled = false;

    const release = () => {
        clearInterval(timer);
        timer = null;
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
    };

    const transcribe = async (blob) => {
        state.value = 'transcribing';
        try {
            const body = new FormData();
            const extension = blob.type.includes('mp4') ? 'm4a' : blob.type.includes('ogg') ? 'ogg' : 'webm';
            body.append('audio', blob, `question.${extension}`);
            const { data } = await api.post('/copilot/transcribe', body, {
                headers: { 'Content-Type': 'multipart/form-data' },
                timeout: 60000,
            });
            const text = (data?.data?.text || '').trim();
            if (text) onText(text);
            else error.value = t('copilot.voice.empty');
        } catch (e) {
            error.value = e?.response?.data?.message || t('copilot.error');
        } finally {
            state.value = 'idle';
        }
    };

    const start = async () => {
        if (state.value !== 'idle') return;
        error.value = '';
        if (!isSupported) {
            error.value = t('copilot.voice.unsupported');
            return;
        }
        try {
            stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        } catch {
            error.value = t('copilot.voice.denied');
            return;
        }

        const mimeType = MIME_CANDIDATES.find((type) => window.MediaRecorder.isTypeSupported?.(type));
        recorder = new window.MediaRecorder(stream, mimeType ? { mimeType, audioBitsPerSecond: 32000 } : undefined);
        chunks = [];
        cancelled = false;
        recorder.ondataavailable = (event) => {
            if (event.data?.size) chunks.push(event.data);
        };
        recorder.onstop = () => {
            const tooShort = performance.now() - startedAt < MIN_RECORDING_MS;
            release();
            const blob = new Blob(chunks, { type: recorder?.mimeType || mimeType || 'audio/webm' });
            recorder = null;
            chunks = [];
            if (cancelled) {
                state.value = 'idle';
                return;
            }
            if (tooShort || blob.size < 1000) {
                state.value = 'idle';
                error.value = t('copilot.voice.empty');
                return;
            }
            transcribe(blob);
        };

        recorder.start();
        startedAt = performance.now();
        seconds.value = 0;
        state.value = 'recording';
        timer = setInterval(() => {
            seconds.value = Math.floor((performance.now() - startedAt) / 1000);
            if (seconds.value >= MAX_RECORDING_SECONDS) stop();
        }, 250);
    };

    const stop = () => {
        if (state.value === 'recording' && recorder?.state === 'recording') recorder.stop();
    };

    /** Drops the recording without sending it (panel closed, chat reset). */
    const cancel = () => {
        cancelled = true;
        if (recorder?.state === 'recording') recorder.stop();
        else release();
    };

    const toggle = () => (state.value === 'recording' ? stop() : start());

    onBeforeUnmount(cancel);

    return { state, seconds, error, isSupported, start, stop, cancel, toggle };
}
