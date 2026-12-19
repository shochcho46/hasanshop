// Checkout: live delivery quote on zone change, saved-address picker, and a submit lock with spinner.
import { money } from './env.js';

export function initCheckout() {
    const form = document.querySelector('[data-checkout]');
    if (!form) return;

    const zoneGroup = form.querySelector('[data-zone-group]');
    const quoteUrl = zoneGroup?.dataset.quoteUrl;

    async function refresh() {
        if (!quoteUrl) return;
        const checked = form.querySelector('input[name="zone"]:checked');
        const url = new URL(quoteUrl, location.href);
        if (checked) url.searchParams.set('zone', checked.value);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!response.ok) return;
            const json = await response.json();
            if (!json?.data) return;
            // Write the final text first (source of truth); the motion layer, if loaded, tweens to it.
            const changes = [];
            const write = (el, text) => {
                if (el.textContent !== text) changes.push({ el, from: el.textContent, to: text });
                el.textContent = text;
            };
            document.querySelectorAll('[data-quote-fee]').forEach((el) => write(el, money(json.data.delivery_fee)));
            document.querySelectorAll('[data-quote-payable]').forEach((el) => write(el, money(json.data.payable)));
            if (changes.length) {
                form.querySelector('.summary')?.classList.remove('is-updated');
                void form.offsetWidth;
                form.querySelector('.summary')?.classList.add('is-updated');
                document.dispatchEvent(new CustomEvent('sf:quote', { detail: { changes } }));
            }
        } catch {
            // The server computes the real fee on submit anyway.
        }
    }

    form.querySelectorAll('input[name="zone"]').forEach((radio) => radio.addEventListener('change', refresh));
    if (form.querySelector('input[name="zone"]:checked')) refresh();

    // Saved addresses fill the normal fields (still editable, validated by the server).
    const fill = (radio) => {
        const set = (name, value) => { const field = form.elements.namedItem(name); if (field && value) field.value = value; };
        set('name', radio.dataset.name);
        set('phone', radio.dataset.phone);
        set('address', radio.dataset.addressText);
        if (radio.dataset.zone) {
            const zone = form.querySelector(`input[name="zone"][value="${CSS.escape(radio.dataset.zone)}"]`);
            if (zone && !zone.checked) { zone.checked = true; refresh(); }
        }
    };
    form.querySelectorAll('input[data-address]').forEach((radio) => {
        radio.addEventListener('change', () => fill(radio));
    });

    // Move focus to the first invalid field (server-side errors).
    const invalid = form.querySelector('[aria-invalid="true"], .has-error input, .has-error textarea');
    if (invalid && document.activeElement !== invalid) invalid.focus();

    // Submit lock: one click, spinner, the idempotency key protects against repeats anyway.
    form.addEventListener('submit', (e) => {
        const button = form.querySelector('[data-submit]');
        if (form.dataset.submitting) { e.preventDefault(); return; }
        form.dataset.submitting = '1';
        if (button) {
            button.classList.add('is-loading');
            button.setAttribute('aria-busy', 'true');
            setTimeout(() => { button.disabled = true; }, 0);
        }
    });
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        delete form.dataset.submitting;
        const button = form.querySelector('[data-submit]');
        if (button) { button.classList.remove('is-loading'); button.disabled = false; button.removeAttribute('aria-busy'); }
    });
}
