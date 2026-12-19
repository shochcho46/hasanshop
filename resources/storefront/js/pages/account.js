// Account area: the nav indicator glides from the previously active tab to the current one; order timelines
// draw (shared with tracking); horizontal status steps fill in; stat counters, card cascades and the parallax
// hero come from the shared layer ([data-count], [data-enter], [data-backdrop]).
import { drawTimelines } from './track.js';

const KEY = 'sf-acc-nav';

function placeInk(gsap, nav) {
    const ink = nav.querySelector('.acc-nav__ink');
    const links = [...nav.querySelectorAll('.acc-nav__link')];
    const active = nav.querySelector('.acc-nav__link.is-active');
    if (!ink || !active) return;

    const vertical = () => window.matchMedia('(min-width: 1024px)').matches;
    const box = (el) => {
        const list = nav.querySelector('.acc-nav__list');
        const lr = list.getBoundingClientRect();
        const r = el.getBoundingClientRect();
        return { x: r.left - lr.left + list.scrollLeft, y: r.top - lr.top, w: r.width, h: r.height };
    };
    const to = (el) => {
        const b = box(el);
        return vertical() ? { x: 0, y: b.y, scaleX: 1, scaleY: b.h / 100 } : { x: b.x, y: 0, scaleX: b.w / 100, scaleY: 1 };
    };

    let previous = null;
    try { previous = links[Number(sessionStorage.getItem(KEY))] || null; } catch { previous = null; }
    const index = links.indexOf(active);
    try { sessionStorage.setItem(KEY, String(index)); } catch { /* private mode */ }

    nav.classList.add('has-ink');
    gsap.set(ink, { ...(previous && previous !== active ? to(previous) : to(active)), opacity: 1 });
    gsap.to(ink, { ...to(active), duration: 0.7, ease: 'expo.out', delay: 0.1 });

    // Keep the active pill in view in the mobile strip.
    if (!vertical()) active.scrollIntoView?.({ block: 'nearest', inline: 'center' });
    window.addEventListener('resize', () => gsap.set(ink, to(active)), { passive: true });
}

function fillSteps({ ScrollTrigger }) {
    document.querySelectorAll('.timeline-steps').forEach((steps) => {
        steps.classList.add('ts-anim');
        ScrollTrigger.create({ trigger: steps, start: 'top 92%', once: true, onEnter: () => steps.classList.add('is-drawn') });
    });
}

export default function account(ctx) {
    const nav = document.querySelector('[data-acc-nav]');
    if (nav) placeInk(ctx.gsap, nav);
    fillSteps(ctx);
    drawTimelines(ctx);
}
