// Motion layer for every storefront page. app.js loads this chunk with a dynamic import, so GSAP,
// ScrollTrigger and Lenis never ship in the initial bundle, and it is never loaded with
// prefers-reduced-motion. Low-power devices get "lite" mode (no Lenis, no pointer effects, lighter tweens).
//
// Order matters: every from-state is applied first, then the `motion-pending` class (set in <head>) is
// removed, so nothing that is already on screen flickers.
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';
import { initBackdrops, initCounters, initGlow, initProgress, countUp, tweenMoney } from './fx.js';
import { initCards, initEnters, initSplits, initWipes } from './reveal.js';
import home from './pages/home.js';
import shop from './pages/shop.js';
import product from './pages/product.js';
import cart from './pages/cart.js';
import checkout from './pages/checkout.js';
import success from './pages/success.js';
import track from './pages/track.js';
import account from './pages/account.js';

gsap.registerPlugin(ScrollTrigger);

/** Per-page extras keyed by <body data-page>. */
const pages = { home, shop, product, cart, checkout, success, track, account };

/** Pages that stay calm: native scrolling, no cursor glow (checkout must never get in the way of typing). */
const calm = new Set(['checkout']);

function startLenis() {
    const lenis = new Lenis({
        duration: 1.1,
        smoothWheel: true,
        wheelMultiplier: 0.95,
        // Nested scrollers keep native wheel scrolling.
        prevent: (node) => node instanceof Element && !!node.closest('dialog, .drawer, .sheet, .search__panel, .mega__panel, [data-lenis-prevent]'),
    });
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add((time) => lenis.raf(time * 1000));
    gsap.ticker.lagSmoothing(0);
    // Anchor links and focus jumps go through Lenis.
    document.addEventListener('click', (e) => {
        const link = e.target.closest?.('a[href^="#"]');
        const target = link && link.getAttribute('href').length > 1 ? document.querySelector(link.getAttribute('href')) : null;
        if (target) { e.preventDefault(); lenis.scrollTo(target, { offset: -90 }); }
    });
    // The cart drawer and filter sheet lock the page while open.
    document.addEventListener('sf:scroll-lock', () => lenis.stop());
    document.addEventListener('sf:scroll-unlock', () => lenis.start());
    window.__lenis = lenis;
    return lenis;
}

export function initMotion({ lite = false, page = 'default', fine = false } = {}) {
    const html = document.documentElement;
    const isCalm = calm.has(page);
    const lenis = !lite && !isCalm ? startLenis() : null;
    const ctx = {
        gsap, ScrollTrigger, lenis, lite, page,
        fine: fine && !lite,
        countUp: (el, opts) => countUp(gsap, el, opts),
        tweenMoney: (el, from, to) => tweenMoney(gsap, el, from, to),
    };

    try {
        initSplits(ctx);
        initEnters(ctx);
        initWipes(ctx);
        initCards(ctx);
        pages[page]?.(ctx);
    } finally {
        html.classList.remove('motion-pending');
        html.classList.add('motion-on');
    }

    initBackdrops(ctx);
    initCounters(ctx);
    if (!isCalm) initProgress(ctx);
    if (!isCalm && ctx.fine) initGlow(ctx);

    // Re-measure once images and fonts have settled.
    if (document.readyState === 'complete') ScrollTrigger.refresh();
    else window.addEventListener('load', () => ScrollTrigger.refresh(), { once: true });
    document.fonts?.ready.then(() => ScrollTrigger.refresh());
}
