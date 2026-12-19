// Shared motion effects for every storefront page (lazy motion chunk only; GSAP is passed in, never imported here).
// - scroll-progress aurora bar
// - cursor-follow aurora glow (desktop fine pointers, not in lite mode)
// - parallax backdrops ([data-backdrop] layers with data-depth), scroll + pointer
// - count-ups ([data-count]) that always end on the server-rendered text
import { digits, money, toAsciiDigits } from './env.js';

/** Thin aurora bar at the top that fills as the page scrolls. */
export function initProgress({ gsap, ScrollTrigger }) {
    const scrollable = () => document.documentElement.scrollHeight - window.innerHeight;
    if (scrollable() < 320) return;
    const bar = document.createElement('div');
    bar.className = 'scroll-progress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);
    gsap.set(bar, { scaleX: 0 });
    gsap.to(bar, { scaleX: 1, ease: 'none', scrollTrigger: { start: 0, end: 'max', scrub: 0.3 } });
    ScrollTrigger.addEventListener('refresh', () => bar.classList.toggle('is-idle', scrollable() < 320));
}

/** Soft aurora glow that trails the cursor (behind content, pointer-events: none). */
export function initGlow({ gsap }) {
    const glow = document.createElement('div');
    glow.className = 'cursor-glow';
    glow.setAttribute('aria-hidden', 'true');
    document.body.appendChild(glow);
    const x = gsap.quickTo(glow, 'x', { duration: 0.8, ease: 'power3' });
    const y = gsap.quickTo(glow, 'y', { duration: 0.8, ease: 'power3' });
    let shown = false;
    window.addEventListener('pointermove', (e) => {
        if (e.pointerType !== 'mouse') return;
        if (!shown) { gsap.set(glow, { x: e.clientX, y: e.clientY }); glow.classList.add('is-on'); shown = true; }
        x(e.clientX);
        y(e.clientY);
    }, { passive: true });
    document.documentElement.addEventListener('mouseleave', () => { glow.classList.remove('is-on'); shown = false; });
}

/**
 * Parallax backdrops: each [data-depth] layer inside [data-backdrop] drifts with scroll in proportion to its
 * depth, and (fine pointers, full mode) follows the pointer over the host section.
 */
export function initBackdrops({ gsap, lite, fine }) {
    document.querySelectorAll('[data-backdrop]').forEach((backdrop) => {
        const host = backdrop.parentElement;
        const layers = [...backdrop.querySelectorAll('[data-depth]')];
        if (!host || !layers.length) return;
        // A host that is on screen at load starts at rest, so nothing jumps when the chunk arrives.
        const atTop = host.getBoundingClientRect().top + window.scrollY < window.innerHeight;
        layers.forEach((layer) => {
            const depth = Number(layer.dataset.depth || 0.3);
            gsap.fromTo(layer, { yPercent: atTop ? 0 : -depth * 18 }, {
                yPercent: depth * (atTop ? 34 : 18),
                ease: 'none',
                scrollTrigger: { trigger: host, start: atTop ? 'top top' : 'top bottom', end: 'bottom top', scrub: lite ? true : 0.6 },
            });
        });

        if (lite || !fine) return;
        const movers = layers.map((layer) => ({
            depth: Number(layer.dataset.depth || 0.3),
            x: gsap.quickTo(layer, 'x', { duration: 1, ease: 'power3' }),
            y: gsap.quickTo(layer, 'y', { duration: 1, ease: 'power3' }),
        }));
        host.addEventListener('pointermove', (e) => {
            const r = host.getBoundingClientRect();
            const px = (e.clientX - r.left) / r.width - 0.5;
            const py = (e.clientY - r.top) / r.height - 0.5;
            movers.forEach((m) => { m.x(px * m.depth * -60); m.y(py * m.depth * -40); });
        });
        host.addEventListener('pointerleave', () => movers.forEach((m) => { m.x(0); m.y(0); }));
    });
}

// Bangla i18n: rendered text may carry Bangla digits (৳১,২০০); read them back as ASCII first.
const plain = (text) => toAsciiDigits(text).replace(/[^0-9.-]/g, '') || '0';

/**
 * Animate a number from `from` to the element's data-count value. Money ("money" format, the default for
 * decimals) is shown in whole taka while moving and always ends on the exact server-rendered text.
 */
export function countUp(gsap, el, { from = null, duration = 1.1, delay = 0 } = {}) {
    // The server-rendered text is the source of truth; remember it once so overlapping tweens end correctly.
    if (el.dataset.countText === undefined) el.dataset.countText = el.textContent;
    const finalText = el.dataset.countText;
    const target = Number(el.dataset.count ?? plain(finalText));
    const start = Number(from ?? el.dataset.countFrom ?? 0);
    if (!Number.isFinite(target) || !Number.isFinite(start) || start === target) return null;
    const isMoney = (el.dataset.countFormat || 'money') === 'money';
    const state = { v: start };
    el.sfCount?.kill();
    el.sfCount = gsap.to(state, {
        v: target, duration, delay, ease: 'power3.out', overwrite: true,
        onUpdate: () => { el.textContent = isMoney ? money(String(Math.round(state.v))) : digits(Math.round(state.v)); },
        onComplete: () => { el.textContent = finalText; },
        onInterrupt: () => { el.textContent = finalText; },
    });
    return el.sfCount;
}

/** Count every [data-count] up once it scrolls into view. */
export function initCounters({ gsap, ScrollTrigger }) {
    document.querySelectorAll('[data-count]:not([data-count-manual])').forEach((el) => {
        ScrollTrigger.create({ trigger: el, start: 'top 96%', once: true, onEnter: () => countUp(gsap, el) });
    });
}

/** Tween a money element between two decimal values (used for live checkout quotes). */
export function tweenMoney(gsap, el, fromText, toText) {
    const from = Number(plain(fromText));
    const to = Number(plain(toText));
    if (!Number.isFinite(from) || !Number.isFinite(to) || from === to) return;
    el.dataset.count = String(to);
    el.dataset.countText = el.textContent;
    countUp(gsap, el, { from, duration: 0.6 });
}
