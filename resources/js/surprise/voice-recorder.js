/**
 * Vocal caché : enregistré au micro (une minute au plus), envoyé tout de
 * suite. Si le navigateur ne sait pas enregistrer (certains navigateurs
 * intégrés), on l'explique au lieu de planter.
 */
import { send } from './http';

const MAX_SECONDS = 60;

const pickMimeType = () =>
    ['audio/webm;codecs=opus', 'audio/mp4', 'audio/ogg;codecs=opus', 'audio/webm'].find(
        (type) => window.MediaRecorder?.isTypeSupported?.(type),
    );

export default () => ({
    supported: Boolean(window.MediaRecorder && navigator.mediaDevices?.getUserMedia),
    recording: false,
    uploading: false,
    seconds: 0,
    problem: '',
    recorder: null,
    ticker: null,

    clock(total) {
        return `${Math.floor(total / 60)}:${String(total % 60).padStart(2, '0')}`;
    },

    async toggle() {
        if (this.recording) {
            this.recorder?.stop();
            return;
        }

        this.problem = '';
        let stream;

        try {
            stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        } catch {
            this.problem = 'Le micro est bloqué. Autorise-le dans les réglages du navigateur, puis réessaie.';
            return;
        }

        const mimeType = pickMimeType();
        const chunks = [];
        const startedAt = Date.now();

        try {
            this.recorder = mimeType ? new MediaRecorder(stream, { mimeType }) : new MediaRecorder(stream);
        } catch {
            stream.getTracks().forEach((track) => track.stop());
            this.supported = false;
            return;
        }

        this.recorder.ondataavailable = (event) => event.data.size && chunks.push(event.data);
        this.recorder.onstop = () => {
            clearInterval(this.ticker);
            stream.getTracks().forEach((track) => track.stop());
            this.recording = false;
            const duration = Math.max(1, Math.round((Date.now() - startedAt) / 1000));
            this.upload(new Blob(chunks, { type: this.recorder.mimeType || mimeType || 'audio/webm' }), duration);
        };

        this.recorder.start();
        this.recording = true;
        this.seconds = 0;
        this.ticker = setInterval(() => {
            this.seconds = Math.floor((Date.now() - startedAt) / 1000);
            if (this.seconds >= MAX_SECONDS) this.recorder.stop();
        }, 250);
    },

    async upload(blob, duration) {
        const form = new FormData();
        const extension = blob.type.includes('mp4') ? 'm4a' : blob.type.includes('ogg') ? 'ogg' : 'webm';
        form.append('kind', 'voice');
        form.append('file', blob, `vocal.${extension}`);
        form.append('duration', String(Math.min(duration, MAX_SECONDS)));

        this.uploading = true;
        try {
            const json = await send('POST', this.urls.media, form);
            this.state.media = this.state.media.filter((media) => media.kind !== 'voice').concat(json.media);
        } catch (error) {
            this.problem = error.message;
        } finally {
            this.uploading = false;
        }
    },

    async remove(media) {
        try {
            await send('DELETE', media.url);
            this.state.media = this.state.media.filter((item) => item.id !== media.id);
        } catch (error) {
            this.problem = error.message;
        }
    },
});
