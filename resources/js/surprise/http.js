/**
 * Requêtes vers le serveur avec le jeton CSRF. Une erreur de validation
 * (422) renvoie son premier message, prêt à afficher.
 */
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export class RequestError extends Error {}

export async function send(method, url, body = null) {
    const isForm = body instanceof FormData;
    let response;

    try {
        response = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf(),
                ...(body && !isForm ? { 'Content-Type': 'application/json' } : {}),
            },
            body: body ? (isForm ? body : JSON.stringify(body)) : null,
        });
    } catch {
        throw new RequestError('Pas de connexion. Vérifie ton réseau et réessaie.');
    }

    if (response.status === 204) {
        return null;
    }

    const json = await response.json().catch(() => ({}));

    if (response.status === 422) {
        const first = Object.values(json.errors ?? {})[0];
        throw new RequestError(Array.isArray(first) ? first[0] : json.message ?? 'Vérifie ta réponse.');
    }

    if (response.status === 429) {
        throw new RequestError('Doucement ! Attends quelques secondes et réessaie.');
    }

    if (!response.ok) {
        throw new RequestError('Une erreur est survenue. Réessaie dans un instant.');
    }

    return json;
}
