/**
 * Hasard déterministe : la même graine (prénom + date + carte) donne
 * toujours les mêmes couleurs et positions, deux cartes jamais.
 */
export function createRng(seed) {
    let state = 0;
    for (let i = 0; i < seed.length; i++) {
        state = (Math.imul(31, state) + seed.charCodeAt(i)) | 0;
    }

    const next = () => {
        state = (state + 0x6d2b79f5) | 0;
        let t = Math.imul(state ^ (state >>> 15), 1 | state);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };

    return {
        next,
        range: (min, max) => min + next() * (max - min),
        int: (min, max) => Math.floor(min + next() * (max - min + 1)),
        pick: (items) => items[Math.floor(next() * items.length)],
        shuffle(items) {
            const copy = [...items];
            for (let i = copy.length - 1; i > 0; i--) {
                const j = Math.floor(next() * (i + 1));
                [copy[i], copy[j]] = [copy[j], copy[i]];
            }
            return copy;
        },
    };
}
