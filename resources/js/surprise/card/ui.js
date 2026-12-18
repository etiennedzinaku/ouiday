/** Petits outils pour construire les écrans des modules (sans framework). */

export function h(tag, attributes = {}, children = []) {
    const element = document.createElement(tag);
    for (const [key, value] of Object.entries(attributes)) {
        if (value === null || value === undefined || value === false) continue;
        if (key === 'class') element.className = value;
        else if (key === 'text') element.textContent = value;
        else if (key === 'html') element.innerHTML = value;
        else if (key.startsWith('on')) element.addEventListener(key.slice(2), value);
        else if (key === 'style' && typeof value === 'object') {
            // Les variables CSS (--nom) ne passent que par setProperty.
            for (const [property, styleValue] of Object.entries(value)) {
                property.startsWith('--') ? element.style.setProperty(property, styleValue) : (element.style[property] = styleValue);
            }
        }
        else element.setAttribute(key, value);
    }
    for (const child of [].concat(children)) {
        if (child !== null && child !== undefined && child !== false) {
            element.append(child instanceof Node ? child : document.createTextNode(String(child)));
        }
    }
    return element;
}

/** Icônes fines (trait currentColor), comme sur le reste du site. */
const ICONS = {
    lock: '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/><path d="M12 14.5v2.5"/>',
    mic: '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0"/><path d="M12 17.5V21"/>',
    hand: '<path d="M8 13V5.5a1.5 1.5 0 0 1 3 0V12"/><path d="M11 11.5v-2a1.5 1.5 0 0 1 3 0v2"/><path d="M14 11.5v-1a1.5 1.5 0 0 1 3 0V15a6 6 0 0 1-6 6h-.5a6 6 0 0 1-5-2.7L3.2 15a1.5 1.5 0 0 1 2.5-1.6L8 16"/>',
    phone: '<rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M11 18.5h2"/>',
    gift: '<rect x="3.5" y="8.5" width="17" height="4" rx="1"/><path d="M5 12.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-7.5"/><path d="M12 8.5V21"/><path d="M12 8.5S10.8 4 8.4 4a2.2 2.2 0 0 0 0 4.5H12Zm0 0s1.2-4.5 3.6-4.5a2.2 2.2 0 0 1 0 4.5H12Z"/>',
    sparkle: '<path d="M12 3v4M12 17v4M3 12h4M17 12h4"/><path d="m6.5 6.5 2 2M15.5 15.5l2 2M17.5 6.5l-2 2M8.5 15.5l-2 2"/>',
    next: '<path d="m9 6 6 6-6 6"/>',
    replay: '<path d="M4 12a8 8 0 1 0 2.3-5.6"/><path d="M4 4v4h4"/>',
};

export function icon(name, className = 'card-icon') {
    const span = document.createElement('span');
    span.className = className;
    span.setAttribute('aria-hidden', 'true');
    span.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">${ICONS[name] ?? ''}</svg>`;
    return span;
}

export function button(label, onClick, variant = 'primary') {
    return h('button', { type: 'button', class: `card-button card-button--${variant}`, onclick: onClick }, label);
}

export const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

/** Fait apparaître un élément après un délai (classe CSS « is-in »). */
export function reveal(element, delay = 0) {
    setTimeout(() => element.classList.add('is-in'), delay);
    return element;
}
