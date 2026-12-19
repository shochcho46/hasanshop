// Small UI behaviours: header state, mega menu, toasts, steppers, bottom sheet, focus trap, copy buttons.
import { escapeHtml, t } from './env.js';

export function initHeader() {
    const header = document.querySelector('[data-header]');
    if (!header) return;
    let last = window.scrollY;
    let ticking = false;
    const update = () => {
        const y = window.scrollY;
        header.classList.toggle('is-scrolled', y > 8);
        // Hide on scroll down, show on scroll up (only once past the header).
        header.classList.toggle('is-hidden', y > last && y > 240 && !header.contains(document.activeElement));
        last = y;
        ticking = false;
    };
    window.addEventListener('scroll', () => {
        if (!ticking) { requestAnimationFrame(update); ticking = true; }
    }, { passive: true });
    update();
}

export function initMega() {
    document.querySelectorAll('[data-mega]').forEach((details) => {
        document.addEventListener('click', (e) => { if (details.open && !details.contains(e.target)) details.open = false; });
        details.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && details.open) { details.open = false; details.querySelector('summary')?.focus(); }
        });
    });
}

const region = () => document.getElementById('toasts');

export function toast(message, { type = 'success', action = null, timeout = 4500 } = {}) {
    const host = region();
    if (!host) return;
    const el = document.createElement('div');
    el.className = `toast toast--${type}`;
    el.innerHTML = `<span>${escapeHtml(message)}${action ? ` <a href="${escapeHtml(action.href)}">${escapeHtml(action.label)}</a>` : ''}</span>`
        + `<button type="button" class="toast__close" aria-label="${escapeHtml(t('dismiss', 'Dismiss'))}">&times;</button>`;
    host.appendChild(el);
    const close = () => {
        el.classList.add('is-leaving');
        setTimeout(() => el.remove(), 300);
    };
    el.querySelector('button').addEventListener('click', close);
    if (timeout) setTimeout(close, timeout);
}

export function initToasts() {
    document.querySelectorAll('[data-toast]').forEach((el) => {
        const close = () => { el.classList.add('is-leaving'); setTimeout(() => el.remove(), 300); };
        el.querySelector('[data-toast-close]')?.addEventListener('click', close);
        setTimeout(close, 6000);
    });
}

export function initSteppers(root = document) {
    root.querySelectorAll('[data-stepper]').forEach((stepper) => {
        if (stepper.dataset.ready) return;
        stepper.dataset.ready = '1';
        const input = stepper.querySelector('input');
        stepper.querySelectorAll('[data-step]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const min = Number(input.min || 0);
                const max = Number(input.max || 99);
                const next = Math.min(max, Math.max(min, (Number(input.value) || 0) + Number(btn.dataset.step)));
                if (String(next) !== input.value) {
                    input.value = String(next);
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        });
    });
}

/** Keep Tab focus inside `container`; returns a release function. */
export function trapFocus(container) {
    const selector = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select, textarea, [tabindex]:not([tabindex="-1"])';
    const onKey = (e) => {
        if (e.key !== 'Tab') return;
        const items = [...container.querySelectorAll(selector)].filter((el) => el.offsetParent !== null);
        if (!items.length) return;
        const first = items[0];
        const last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    };
    container.addEventListener('keydown', onKey);
    return () => container.removeEventListener('keydown', onKey);
}

export function initSheets() {
    document.querySelectorAll('[data-sheet-open]').forEach((button) => {
        const sheet = document.getElementById(button.dataset.sheetOpen);
        if (!sheet) return;
        let scrim = null;
        let release = null;
        const close = () => {
            if (!sheet.classList.contains('is-open')) return;
            document.dispatchEvent(new CustomEvent('sf:scroll-unlock'));
            sheet.classList.remove('is-open');
            button.setAttribute('aria-expanded', 'false');
            scrim?.remove();
            scrim = null;
            release?.();
            document.removeEventListener('keydown', onEsc);
            button.focus();
        };
        const onEsc = (e) => { if (e.key === 'Escape') close(); };
        button.addEventListener('click', () => {
            document.dispatchEvent(new CustomEvent('sf:scroll-lock'));
            sheet.classList.add('is-open');
            button.setAttribute('aria-expanded', 'true');
            scrim = document.createElement('div');
            scrim.className = 'sheet-scrim';
            scrim.addEventListener('click', close);
            sheet.before(scrim);
            release = trapFocus(sheet);
            document.addEventListener('keydown', onEsc);
            sheet.querySelector('select, input, button')?.focus();
        });
        sheet.querySelectorAll('[data-sheet-close]').forEach((b) => b.addEventListener('click', close));
    });
    // Desktop: changing the sort submits straight away.
    document.querySelectorAll('[data-autosubmit]').forEach((select) => {
        select.addEventListener('change', () => {
            if (window.matchMedia('(min-width: 1024px)').matches) select.form?.requestSubmit();
        });
    });
}

export function initCopy() {
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const field = document.querySelector(button.dataset.copy);
            if (!field) return;
            const label = button.querySelector('span');
            const original = label?.textContent;
            try {
                await navigator.clipboard.writeText(field.value);
            } catch {
                field.select();
                document.execCommand?.('copy');
            }
            if (label) {
                label.textContent = button.dataset.copiedText || t('copied', 'Copied!');
                setTimeout(() => { label.textContent = original; }, 2000);
            }
        });
    });
}

export function initLoadMore() {
    const button = document.querySelector('[data-load-more]');
    const grid = document.querySelector('[data-grid]');
    if (!button || !grid) return;
    button.hidden = false;
    button.closest('.loadmore')?.classList.add('is-enhanced');
    button.addEventListener('click', async () => {
        const url = new URL(button.dataset.loadMore, window.location.href);
        url.searchParams.set('partial', '1');
        button.disabled = true;
        button.textContent = t('loading', 'Loading…');
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            const data = await response.json();
            const template = document.createElement('template');
            template.innerHTML = data.html;
            const cards = [...template.content.children];
            grid.append(...cards);
            cards[0]?.querySelector('a[href]:not([tabindex="-1"])')?.focus({ preventScroll: true });
            document.dispatchEvent(new CustomEvent('sf:content', { detail: { root: grid } }));
            // Account for the new height (ScrollTrigger listens for this too).
            window.dispatchEvent(new Event('resize'));
            if (data.next) {
                button.dataset.loadMore = data.next;
                button.disabled = false;
                button.textContent = t('load_more', 'Load more');
            } else {
                button.remove();
            }
        } catch {
            // Fall back to the normal pagination links.
            button.closest('.loadmore')?.classList.remove('is-enhanced');
            button.remove();
        }
    });
}

export function initCartPage() {
    // Cart page: changing a quantity submits its own form (server re-prices).
    document.querySelectorAll('[data-line-update]').forEach((form) => {
        let timer = null;
        form.querySelector('input[name="quantity"]')?.addEventListener('change', () => {
            clearTimeout(timer);
            timer = setTimeout(() => form.requestSubmit(), 450);
        });
    });
}

export function initOtp() {
    const group = document.querySelector('[data-otp]');
    if (group) {
        const digits = [...group.querySelectorAll('input')];
        digits.forEach((input, i) => {
            input.addEventListener('input', () => {
                input.value = input.value.replace(/\D/g, '').slice(-1);
                if (input.value && digits[i + 1]) digits[i + 1].focus();
            });
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !input.value && digits[i - 1]) digits[i - 1].focus();
            });
            input.addEventListener('paste', (e) => {
                const code = (e.clipboardData?.getData('text') || '').replace(/\D/g, '').slice(0, digits.length);
                if (!code) return;
                e.preventDefault();
                code.split('').forEach((d, j) => { digits[j].value = d; });
                digits[Math.min(code.length, digits.length) - 1].focus();
            });
        });
    }
    const timer = document.querySelector('[data-otp-timer]');
    if (timer) {
        let left = Number(timer.dataset.otpTimer) || 0;
        const wait = timer.querySelector('[data-otp-wait]');
        const resend = timer.querySelector('[data-otp-resend]');
        const out = timer.querySelector('[data-otp-countdown]');
        if (left > 0 && resend) {
            resend.hidden = true;
            const tick = setInterval(() => {
                left -= 1;
                if (out) out.textContent = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;
                if (left <= 0) {
                    clearInterval(tick);
                    if (wait) wait.hidden = true;
                    resend.hidden = false;
                }
            }, 1000);
        }
    }
}

export function initRevealLite() {
    const items = document.querySelectorAll('[data-reveal]');
    if (!items.length || !('IntersectionObserver' in window)) return;
    document.documentElement.classList.add('reveal-ready');
    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) { entry.target.classList.add('is-in'); io.unobserve(entry.target); }
        });
    }, { rootMargin: '0px 0px -8% 0px' });
    items.forEach((el) => io.observe(el));
}

export function initConfetti(reduced) {
    const host = document.querySelector('[data-confetti]');
    if (!host || reduced) return;
    const colors = ['#FF8A1F', '#E6357A', '#6C3CE9', '#12B5A6', '#E9C46A'];
    const pieces = Math.min(90, Math.round(window.innerWidth / 8));
    for (let i = 0; i < pieces; i += 1) {
        const p = document.createElement('span');
        p.className = 'confetti';
        p.style.left = `${Math.random() * 100}vw`;
        p.style.background = colors[i % colors.length];
        p.style.setProperty('--dx', `${(Math.random() - 0.5) * 40}vw`);
        p.style.setProperty('--rot', `${360 + Math.random() * 720}deg`);
        p.style.animationDelay = `${Math.random() * 0.4}s`;
        p.style.animationDuration = `${1.8 + Math.random() * 1.4}s`;
        p.setAttribute('aria-hidden', 'true');
        document.body.appendChild(p);
        setTimeout(() => p.remove(), 3800);
    }
}

/**
 * One submit per click for forms marked [data-submit-lock]: the button shows a spinner and is disabled after
 * the browser has captured the form data. bfcache restores reset it.
 */
export function initSubmitLock() {
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (e.defaultPrevented || !form.matches?.('[data-submit-lock]')) return;
        const button = e.submitter || form.querySelector('button[type="submit"]');
        if (!button || button.dataset.busy) return;
        button.dataset.busy = '1';
        button.classList.add('is-loading');
        button.setAttribute('aria-busy', 'true');
        if (!button.querySelector('.spinner')) button.insertAdjacentHTML('beforeend', '<span class="spinner" aria-hidden="true"></span>');
        setTimeout(() => { button.disabled = true; }, 0);
    });
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('[data-submit-lock] [data-busy]').forEach((button) => {
            button.disabled = false;
            button.classList.remove('is-loading');
            button.removeAttribute('aria-busy');
            delete button.dataset.busy;
        });
    });
}

/**
 * Horizontal rails ([data-drag-rail]): native scroll-snap everywhere; on mouse pointers you can also drag them.
 * A drag never triggers the link underneath.
 */
export function initDragRails(fine) {
    if (!fine) return;
    document.querySelectorAll('[data-drag-rail]').forEach((rail) => {
        let startX = 0;
        let startLeft = 0;
        let moved = false;
        let down = false;
        rail.addEventListener('pointerdown', (e) => {
            if (e.pointerType !== 'mouse' || e.button !== 0 || e.target.closest('button, input, form')) return;
            down = true; moved = false; startX = e.clientX; startLeft = rail.scrollLeft;
        });
        rail.addEventListener('pointermove', (e) => {
            if (!down) return;
            const dx = e.clientX - startX;
            if (!moved && Math.abs(dx) > 6) {
                moved = true;
                rail.classList.add('is-dragging');
                rail.setPointerCapture?.(e.pointerId);
            }
            if (moved) rail.scrollLeft = startLeft - dx;
        });
        const end = () => {
            if (!down) return;
            down = false;
            rail.classList.remove('is-dragging');
        };
        rail.addEventListener('pointerup', end);
        rail.addEventListener('pointercancel', end);
        rail.addEventListener('click', (e) => { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
        rail.addEventListener('dragstart', (e) => e.preventDefault());
    });
}

/** Product page (mobile): the sticky buy bar tucks away while the real buy form is on screen. */
export function initBuybar() {
    const bar = document.querySelector('[data-buybar]');
    const form = document.getElementById('buy-form');
    if (!bar || !form || !('IntersectionObserver' in window)) return;
    new IntersectionObserver(([entry]) => {
        bar.classList.toggle('is-tucked', entry.isIntersecting);
    }, { rootMargin: '0px 0px -10% 0px' }).observe(form);
}
