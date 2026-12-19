// Reveals shared by every page (split-line headlines, [data-enter] intros, clip-path wipes, batched card
// entrances) plus the home-only pieces (hero intro, pinned category rail, scroll-velocity marquee).
//
// Flicker rule: anything already on screen at load is either hidden by the `motion-pending` class (set in
// <head>, with a CSS failsafe) until its from-state is applied, or is not animated from opacity 0 at all.

const esc = (s) => s.replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]));

/** Wrap each visual line of an element's text in .split-line > span (idempotent). */
export function splitLines(el) {
    if (el.dataset.splitDone) return [...el.querySelectorAll('.split-line > span')];
    const text = el.textContent.trim().replace(/\s+/g, ' ');
    el.setAttribute('aria-label', text);
    el.innerHTML = text.split(' ').map((w) => `<span class="split-word" aria-hidden="true">${esc(w)}</span>`).join(' ');
    const words = [...el.querySelectorAll('.split-word')];
    const lines = [];
    let top = null;
    words.forEach((word) => {
        const y = word.offsetTop;
        if (top === null || Math.abs(y - top) > 4) { lines.push([]); top = y; }
        lines[lines.length - 1].push(word.textContent);
    });
    el.innerHTML = lines.map((line) => `<span class="split-line" aria-hidden="true"><span>${esc(line.join(' '))}</span></span>`).join('');
    el.dataset.splitDone = '1';
    return [...el.querySelectorAll('.split-line > span')];
}

const onScreen = (el) => el.getBoundingClientRect().top < window.innerHeight * 0.95;

/** Split-line headline reveals. In the first viewport they play at once; further down, on scroll. */
export function initSplits({ gsap }) {
    document.querySelectorAll('[data-split]').forEach((el) => {
        const lines = splitLines(el);
        const inHero = !!el.closest('.hero');
        gsap.set(el, { opacity: 1 });
        gsap.from(lines, {
            yPercent: 110, rotate: inHero ? 3 : 1.5, duration: inHero ? 1.15 : 0.95, ease: 'power4.out', stagger: 0.09,
            delay: onScreen(el) ? (inHero ? 0.15 : 0.05) : 0,
            scrollTrigger: onScreen(el) ? undefined : { trigger: el, start: 'top 88%' },
        });
    });
}

/**
 * [data-enter] intros: "" fades up, "children" staggers the children, "pop" springs in, "flip" folds down
 * like a ticket. Elements off screen wait for their scroll position.
 */
export function initEnters({ gsap, lite }) {
    let i = 0;
    document.querySelectorAll('[data-enter]').forEach((el) => {
        const kind = el.dataset.enter;
        const visible = onScreen(el);
        const delay = visible ? 0.08 + Math.min(i++, 6) * 0.07 : 0;
        const scrollTrigger = visible ? undefined : { trigger: el, start: 'top 90%' };
        gsap.set(el, { opacity: 1 });
        if (kind === 'children') {
            gsap.from(el.children, { y: 26, opacity: 0, duration: 0.75, ease: 'power3.out', stagger: lite ? 0.04 : 0.07, delay, scrollTrigger, clearProps: 'transform' });
        } else if (kind === 'pop') {
            gsap.from(el, { scale: 0.6, opacity: 0, duration: 0.9, ease: 'back.out(2.2)', delay, scrollTrigger, clearProps: 'transform' });
        } else if (kind === 'flip') {
            gsap.from(el, { rotateX: -95, transformPerspective: 900, transformOrigin: '50% 0%', opacity: 0, duration: 1.1, ease: 'back.out(1.6)', delay: delay + 0.35, scrollTrigger, clearProps: 'transform' });
        } else {
            gsap.from(el, { y: 22, opacity: 0, duration: 0.8, ease: 'power3.out', delay, scrollTrigger, clearProps: 'transform' });
        }
    });
}

/** Clip-path section wipes. */
export function initWipes({ gsap }) {
    document.querySelectorAll('[data-wipe]').forEach((section) => {
        gsap.fromTo(section, { clipPath: 'inset(8% 4% 0% 4% round 32px)' }, {
            clipPath: 'inset(0% 0% 0% 0% round 0px)', ease: 'none',
            scrollTrigger: { trigger: section, start: 'top 95%', end: 'top 45%', scrub: true },
        });
    });
}

/**
 * Staggered card entrances with ScrollTrigger.batch. Only cards below the fold start hidden (no flicker and
 * no delayed LCP); "Load more" appends (sf:content) cascade in straight away.
 */
export function initCards({ gsap, ScrollTrigger, lite }) {
    const from = { opacity: 0, y: 48, rotateX: lite ? 0 : -10, transformPerspective: 900, transformOrigin: '50% 0%' };
    const show = (batch) => gsap.to(batch, {
        opacity: 1, y: 0, rotateX: 0, duration: 0.9, ease: 'power3.out', stagger: lite ? 0.04 : 0.08, overwrite: true, clearProps: 'transform,opacity',
    });

    const fresh = () => [...document.querySelectorAll('[data-stagger] > *')].filter((el) => !el.dataset.cardin);
    const below = fresh().filter((el) => {
        el.dataset.cardin = '1';
        return el.getBoundingClientRect().top > window.innerHeight * 0.92;
    });
    if (below.length) {
        gsap.set(below, from);
        ScrollTrigger.batch(below, { start: 'top 94%', once: true, onEnter: show });
    }

    document.addEventListener('sf:content', () => {
        const added = fresh();
        added.forEach((el) => { el.dataset.cardin = '1'; });
        if (!added.length) return;
        gsap.set(added, from);
        show(added);
        ScrollTrigger.refresh();
    });
}

/* ---------- Home only ---------- */

export function initHeroIntro({ gsap }) {
    const hero = document.querySelector('.hero');
    if (!hero) return;
    gsap.set(hero.querySelectorAll('.hero__kicker, .hero__sub, .hero__cta'), { opacity: 1 });
    gsap.from(hero.querySelectorAll('.hero__kicker, .hero__sub, .hero__cta'), { y: 24, opacity: 0, duration: 0.9, ease: 'power3.out', stagger: 0.08, delay: 0.45 });
    // No opacity on the cut-outs: one of them is usually the LCP image.
    gsap.from(hero.querySelectorAll('.float'), { scale: 0.86, duration: 1.4, ease: 'expo.out', stagger: 0.1, delay: 0.1 });
}

/** Pinned horizontal category rail (desktop only); mobile keeps the native snap carousel. */
export function initPinnedRail({ gsap }) {
    const mm = gsap.matchMedia();
    mm.add('(min-width: 1024px)', () => {
        document.querySelectorAll('[data-pin-rail]').forEach((rail) => {
            const track = rail.querySelector('[data-rail-track]');
            const distance = () => Math.max(0, track.scrollWidth - window.innerWidth + 80);
            if (distance() < 40) return;
            rail.classList.add('is-pinned');
            const tween = gsap.to(track, {
                x: () => -distance(), ease: 'none',
                scrollTrigger: { trigger: rail, start: 'top top+=90', end: () => `+=${distance()}`, pin: true, scrub: 0.8, invalidateOnRefresh: true },
            });
            return () => { tween.scrollTrigger?.kill(); tween.kill(); rail.classList.remove('is-pinned'); gsap.set(track, { x: 0 }); };
        });
    });
}

/** Scroll-velocity marquee: scrolling speeds it up (and reverses it when scrolling up). */
export function initVelocityMarquee({ gsap, ScrollTrigger }) {
    document.querySelectorAll('[data-velocity]').forEach((track) => {
        track.style.animation = 'none';
        const loop = gsap.to(track, { xPercent: -50, ease: 'none', duration: 38, repeat: -1 });
        let settle = null;
        ScrollTrigger.create({
            onUpdate: (self) => {
                const boost = gsap.utils.clamp(-6, 6, self.getVelocity() / 260);
                gsap.to(loop, { timeScale: boost === 0 ? 1 : boost, duration: 0.25, overwrite: true });
                clearTimeout(settle);
                settle = setTimeout(() => gsap.to(loop, { timeScale: 1, duration: 0.8 }), 180);
            },
        });
    });
}
