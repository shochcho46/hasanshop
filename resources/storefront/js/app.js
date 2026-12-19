// Aurora Bazaar storefront entry (Vite). Every feature is progressive enhancement over working HTML.
import { lowPower, reducedMotion, finePointer } from './env.js';
import { initCart } from './cart.js';
import { initSearch } from './search.js';
import { initTilt } from './tilt.js';
import {
    initBuybar, initConfetti, initCopy, initCartPage, initDragRails, initHeader, initLoadMore, initMega, initOtp, initRevealLite, initSheets,
    initSteppers, initSubmitLock, initToasts,
} from './ui.js';

const html = document.documentElement;

function motionOff() {
    html.classList.remove('motion-pending');
}

/** Run when the browser is idle (checkout: never compete with the first keystrokes). */
const idle = (fn) => ('requestIdleCallback' in window ? window.requestIdleCallback(fn, { timeout: 1500 }) : setTimeout(fn, 300));

function boot() {
    initHeader();
    initMega();
    initToasts();
    initSteppers();
    initSheets();
    initCart();
    initSearch();
    initLoadMore();
    initCartPage();
    initCopy();
    initOtp();
    initConfetti(reducedMotion);
    initSubmitLock();
    initDragRails(finePointer);
    initBuybar();

    const tilt = finePointer && !reducedMotion && !lowPower;
    if (tilt) initTilt();
    document.addEventListener('sf:content', (e) => {
        initSteppers(e.detail.root);
        if (tilt) initTilt(e.detail.root);
    });

    // IntersectionObserver class toggles for [data-reveal] (static pages); independent of the GSAP layer.
    initRevealLite();

    // GSAP + ScrollTrigger + Lenis on every storefront page, as a lazy chunk; never with reduced motion.
    // motion.js dispatches per-page extras by <body data-page>.
    if (reducedMotion) {
        motionOff();
    } else {
        const page = document.body.dataset.page || 'default';
        const start = () => import('./motion.js')
            .then((m) => m.initMotion({ lite: lowPower, page, fine: finePointer }))
            .catch(motionOff);
        if (page === 'checkout') idle(start);
        else start();
    }

    if (document.querySelector('[data-gallery]')) import('./gallery.js').then((m) => m.initGallery());
    if (document.querySelector('[data-checkout]')) import('./checkout.js').then((m) => m.initCheckout());
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
else boot();
