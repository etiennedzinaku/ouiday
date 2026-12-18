/**
 * Photos de la carte : réduites dans le téléphone (1280 px, JPEG) avant
 * l'envoi, pour économiser les données et l'espace sur le serveur.
 */
import { send } from './http';

const MAX_PHOTOS = 6;
const MAX_SIZE = 1280;

function loadImage(file) {
    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const image = new Image();
        image.onload = () => resolve({ image, url });
        image.onerror = () => {
            URL.revokeObjectURL(url);
            reject(new Error('image'));
        };
        image.src = url;
    });
}

/** Réduit la photo ; en cas d'échec, envoie l'originale. */
async function shrink(file) {
    try {
        const { image, url } = await loadImage(file);
        const scale = Math.min(1, MAX_SIZE / Math.max(image.naturalWidth, image.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(image.naturalWidth * scale);
        canvas.height = Math.round(image.naturalHeight * scale);
        canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
        URL.revokeObjectURL(url);
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.82));
        return blob ? new File([blob], 'photo.jpg', { type: 'image/jpeg' }) : file;
    } catch {
        return file;
    }
}

export default () => ({
    uploading: 0,
    problem: '',

    get remaining() {
        return MAX_PHOTOS - this.photos().length - this.uploading;
    },

    async pick(event) {
        const files = Array.from(event.target.files || []).slice(0, Math.max(0, this.remaining));
        event.target.value = '';
        this.problem = '';

        for (const file of files) {
            this.uploading++;
            try {
                const form = new FormData();
                form.append('kind', 'photo');
                form.append('file', await shrink(file));
                const json = await send('POST', this.urls.media, form);
                this.state.media.push(json.media);
            } catch (error) {
                this.problem = error.message;
            } finally {
                this.uploading--;
            }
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
