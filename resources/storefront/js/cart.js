// Add to cart (fetch + fly-to-cart), the cart drawer and the header badge.
// Without JS every form still POSTs normally and the cart buttons are links to /cart.
import { config, digits, escapeHtml, firstError, lowPower, money, reducedMotion, request, t } from './env.js';
import { flyToBag } from './bagfx.js';
import { toast, trapFocus } from './ui.js';

const routes = () => config().routes || {};

function setCount(count) {
    document.querySelectorAll('[data-cart-count]').forEach((badge) => {
        badge.textContent = digits(count);
        badge.classList.toggle('is-empty', !count);
        badge.classList.remove('is-bump');
        void badge.offsetWidth; // restart the bump animation
        if (count) badge.classList.add('is-bump');
    });
    document.querySelectorAll('[data-cart-open]').forEach((link) => {
        link.setAttribute('aria-label', count === 1
            ? t('cart_count_one', 'Cart, :count item', { count: digits(count) })
            : t('cart_count_other', 'Cart, :count items', { count: digits(count) }));
    });
}

function visibleCartTarget() {
    return [...document.querySelectorAll('[data-cart-open]')].find((el) => el.offsetParent !== null && el.getBoundingClientRect().width > 0);
}

// ---------- Drawer ----------
let drawer;
let release = null;
let opener = null;

function lineHtml(item) {
    return `
        <div class="dline" data-item="${item.item_id}">
            <img src="${escapeHtml(item.product.image)}" alt="" width="64" height="64" loading="lazy">
            <div>
                <a class="dline__name" href="${escapeHtml(item.product.slug ? `${routes().product}/${encodeURIComponent(item.product.slug)}` : routes().cart)}">${escapeHtml(item.product.name)}</a>
                <div class="price price--sm"><span class="price__now">${money(item.unit_selling_price)}</span>${
                    Number(item.unit_discount) > 0 ? `<s class="price__was">${money(item.unit_regular_price)}</s>` : ''}</div>
                ${item.issue ? `<p class="dline__issue">${escapeHtml(item.issue)}</p>` : ''}
                <div class="dline__row">
                    <div class="stepper" style="height:40px">
                        <button type="button" class="stepper__btn" data-qty="${item.quantity - 1}" aria-label="${escapeHtml(t('decrease_qty', 'Decrease quantity of :name', { name: item.product.name }))}">−</button>
                        <span class="stepper__input" style="display:grid;place-items:center" aria-live="polite">${digits(item.quantity)}</span>
                        <button type="button" class="stepper__btn" data-qty="${item.quantity + 1}" aria-label="${escapeHtml(t('increase_qty', 'Increase quantity of :name', { name: item.product.name }))}" ${item.quantity >= item.max_qty ? 'disabled' : ''}>+</button>
                    </div>
                    <strong>${money(item.line_total)}</strong>
                </div>
                <button type="button" class="linkbtn" data-remove aria-label="${escapeHtml(t('remove_item', 'Remove :name', { name: item.product.name }))}">${escapeHtml(t('remove', 'Remove'))}</button>
            </div>
        </div>`;
}

function render(summary) {
    const body = drawer.querySelector('[data-drawer-lines]');
    const foot = drawer.querySelector('[data-drawer-foot]');
    setCount(summary.count || 0);
    if (!summary.items || !summary.items.length) {
        body.innerHTML = `<div class="empty"><div class="empty__orb" aria-hidden="true"></div><h2 class="empty__title">${escapeHtml(t('cart_empty', 'Your cart is empty.'))}</h2><p class="empty__body">${escapeHtml(t('cart_empty_body', 'Add something you love.'))}</p><a class="btn btn--primary" href="${escapeHtml(routes().shop || '/shop')}">${escapeHtml(t('browse_products', 'Browse products'))}</a></div>`;
        foot.hidden = true;
        return;
    }
    const notices = (summary.notices || []).map((n) => `<p class="alert alert--warn">${escapeHtml(n)}</p>`).join('');
    body.innerHTML = notices + summary.items.map(lineHtml).join('');
    foot.hidden = false;
    foot.querySelectorAll('[data-sum]').forEach((el) => { el.textContent = (el.dataset.sum === 'discount_total' ? '-' : '') + money(summary[el.dataset.sum]); });
    const discountRow = foot.querySelector('[data-sum-row="discount_total"]');
    if (discountRow) discountRow.hidden = !(Number(summary.discount_total) > 0);
    const checkout = foot.querySelector('[data-drawer-checkout]');
    if (checkout) {
        checkout.classList.toggle('is-disabled', !summary.can_checkout);
        checkout.setAttribute('aria-disabled', summary.can_checkout ? 'false' : 'true');
    }
}

async function load() {
    const { ok, data } = await request(routes().cartSummary);
    if (ok && data?.data) render(data.data);
    else drawer.querySelector('[data-drawer-lines]').innerHTML = '<p class="alert alert--error">' + escapeHtml(t('cart_load_failed', 'Could not load your cart.')) + ' <a href="' + escapeHtml(routes().cart) + '">' + escapeHtml(t('open_cart_page', 'Open the cart page')) + '</a></p>';
}

function onKey(e) {
    if (e.key === 'Escape') closeDrawer();
}

export function openDrawer(trigger = null) {
    if (!drawer) return;
    opener = trigger || document.activeElement;
    drawer.hidden = false;
    drawer.classList.remove('is-closing');
    document.documentElement.style.overflow = 'hidden';
    document.dispatchEvent(new CustomEvent('sf:scroll-lock'));
    const panel = drawer.querySelector('.drawer__panel');
    release = trapFocus(panel);
    document.addEventListener('keydown', onKey);
    panel.focus();
    load();
}

export function closeDrawer() {
    if (!drawer || drawer.hidden) return;
    drawer.classList.add('is-closing');
    document.removeEventListener('keydown', onKey);
    release?.();
    setTimeout(() => {
        drawer.hidden = true;
        drawer.classList.remove('is-closing');
        document.documentElement.style.overflow = '';
        document.dispatchEvent(new CustomEvent('sf:scroll-unlock'));
        opener?.focus?.();
    }, reducedMotion ? 0 : 280);
}

async function changeLine(itemId, quantity) {
    const url = `${routes().cartItem}/${itemId}`;
    const { ok, data } = quantity <= 0
        ? await request(url, { method: 'DELETE' })
        : await request(url, { method: 'PATCH', body: { quantity } });
    if (ok && data?.data) render(data.data);
    else toast(firstError(data), { type: 'error' });
}

export function initCart() {
    drawer = document.querySelector('[data-drawer]');

    // Upgrade add-to-cart forms. "Buy now" (formaction) keeps the normal POST → checkout.
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest?.('form[data-add-to-cart]');
        if (!form || !window.fetch) return;
        const submitter = e.submitter;
        if (submitter && (submitter.hasAttribute('formaction') || submitter.hasAttribute('data-buy-now'))) return;
        e.preventDefault();
        const button = submitter || form.querySelector('[type="submit"]');
        if (button?.disabled) return;
        if (button) { button.disabled = true; button.setAttribute('aria-busy', 'true'); }
        const card = form.closest('.pcard, .pdp');
        const image = card?.querySelector('.pcard__media img, .gallery__slide.is-active img');
        try {
            const { ok, data } = await request(form.action, { method: 'POST', body: new FormData(form) });
            if (!ok) {
                toast(firstError(data), { type: 'error' });
                return;
            }
            // Use the product image when it is actually on screen; otherwise launch from the button.
            const visibleImage = image && image.getBoundingClientRect().width > 0 ? image : null;
            await flyToBag(visibleImage || button, visibleCartTarget(), { lite: lowPower });
            setCount(data?.meta?.count ?? data?.data?.count ?? 0);
            if (button?.classList.contains('btn-add')) {
                button.classList.add('is-added');
                setTimeout(() => button.classList.remove('is-added'), 1400);
            }
            if (drawer && window.matchMedia('(min-width: 768px)').matches) {
                openDrawer(button);
            } else {
                toast(data?.message || t('added_to_cart', 'Added to your cart.'), { action: { href: routes().checkout || routes().cart, label: routes().checkout ? t('checkout', 'Checkout') : t('view_cart', 'View cart') } });
            }
        } catch {
            form.submit(); // network trouble: fall back to the plain POST
        } finally {
            if (button) { button.disabled = false; button.removeAttribute('aria-busy'); }
        }
    });

    if (!drawer) return;

    document.querySelectorAll('[data-cart-open]').forEach((link) => {
        link.addEventListener('click', (e) => {
            // The cart page itself and the checkout keep the normal link behaviour.
            if (document.body.dataset.page === 'cart' || document.body.dataset.page === 'checkout') return;
            e.preventDefault();
            openDrawer(link);
        });
    });
    drawer.querySelectorAll('[data-drawer-close]').forEach((el) => el.addEventListener('click', closeDrawer));
    drawer.addEventListener('click', (e) => {
        const line = e.target.closest('[data-item]');
        if (!line) return;
        const qtyButton = e.target.closest('[data-qty]');
        if (qtyButton) changeLine(line.dataset.item, Number(qtyButton.dataset.qty));
        if (e.target.closest('[data-remove]')) changeLine(line.dataset.item, 0);
        const checkout = e.target.closest('[data-drawer-checkout][aria-disabled="true"]');
        if (checkout) e.preventDefault();
    });
    drawer.querySelector('[data-drawer-checkout]')?.addEventListener('click', (e) => {
        if (e.currentTarget.getAttribute('aria-disabled') === 'true') {
            e.preventDefault();
            toast(t('needs_attention', 'Some items need attention. Open the cart to fix them.'), { type: 'warning' });
        }
    });
}
