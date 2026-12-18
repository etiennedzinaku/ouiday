/**
 * localStorage protégé : navigation privée, stockage plein ou bloqué ne
 * doivent jamais casser la page.
 */
export function read(key, fallback) {
    try {
        const value = localStorage.getItem(key);
        return value === null ? fallback : JSON.parse(value);
    } catch {
        return fallback;
    }
}

export function write(key, value) {
    try {
        localStorage.setItem(key, JSON.stringify(value));
    } catch {
        // Stockage indisponible : la page fonctionne quand même.
    }
}
