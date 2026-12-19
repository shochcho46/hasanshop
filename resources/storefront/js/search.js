// Live search suggestions (combobox + listbox). Submitting the form always works without JS.
import { config, digits, escapeHtml, t } from './env.js';

function setup(form) {
    const input = form.querySelector('input[name="q"]');
    const panel = form.querySelector('[role="listbox"]');
    if (!input || !panel) return;
    let timer = null;
    let controller = null;
    let active = -1;

    const options = () => [...panel.querySelectorAll('[role="option"]')];
    const close = () => {
        panel.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        active = -1;
    };
    const highlight = (index) => {
        const list = options();
        if (!list.length) return;
        active = (index + list.length) % list.length;
        list.forEach((el, i) => el.setAttribute('aria-selected', i === active ? 'true' : 'false'));
        input.setAttribute('aria-activedescendant', list[active].id);
        list[active].scrollIntoView({ block: 'nearest' });
    };

    async function suggest(term) {
        controller?.abort();
        controller = new AbortController();
        try {
            const url = new URL(config().routes.suggest, location.href);
            url.searchParams.set('q', term);
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal, credentials: 'same-origin' });
            if (response.status === 429) return;
            const json = await response.json();
            const items = json?.data || [];
            const id = input.id || 'search';
            panel.innerHTML = items.length
                ? items.map((item, i) => `
                    <a class="suggest" id="${id}-opt-${i}" role="option" aria-selected="false" href="${escapeHtml(item.url)}">
                        <img src="${escapeHtml(item.image)}" alt="" width="48" height="48" loading="lazy">
                        <span><span class="suggest__name">${escapeHtml(item.name)}</span>${item.category ? `<span class="suggest__cat">${escapeHtml(item.category)}</span>` : ''}</span>
                        <span class="suggest__price">${escapeHtml(item.price)}${item.regular_price ? `<s>${escapeHtml(item.regular_price)}</s>` : ''}</span>
                    </a>`).join('') + `<a class="suggest-all" href="${escapeHtml(json.meta?.search_url || '#')}">${escapeHtml(t('see_all_results', 'See all :count results', { count: digits(Number(json.meta?.total || 0)) }))}</a>`
                : `<p class="suggest-empty">${escapeHtml(t('no_match', 'No products match “:term”.', { term }))}</p>`;
            panel.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            active = -1;
        } catch (error) {
            if (error.name !== 'AbortError') close();
        }
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const term = input.value.trim();
        if (term.length < 2) { close(); return; }
        timer = setTimeout(() => suggest(term), 220);
    });
    input.addEventListener('keydown', (e) => {
        if (panel.hidden) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); highlight(active + 1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); highlight(active - 1); }
        else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); options()[active]?.click(); }
        else if (e.key === 'Escape') { close(); }
    });
    document.addEventListener('click', (e) => { if (!form.contains(e.target)) close(); });
}

export function initSearch() {
    document.querySelectorAll('form[data-search]').forEach(setup);
}
