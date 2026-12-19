// Product page: gallery depth (scroll-linked zoom, halo at its own depth, pointer parallax of the image and
// its chips), price count (down from the regular price when discounted), "You save" pop, related products
// rail cascading in from the side. The sticky info column is CSS; the mobile buy bar is ui.js (works without
// this chunk).
export default function product({ gsap, ScrollTrigger, fine, lite, countUp }) {
    const gallery = document.querySelector('[data-gallery]');
    const stage = gallery?.querySelector('[data-gallery-stage]');
    if (gallery && stage) {
        const desktop = window.matchMedia('(min-width: 1024px)').matches;
        gsap.fromTo(stage.querySelectorAll('.gallery__slide img'), { scale: 1 }, {
            scale: 1.12, ease: 'none',
            scrollTrigger: { trigger: gallery, start: desktop ? 'top top+=100' : 'top top', end: 'bottom top', scrub: true },
        });
        const halo = gallery.querySelector('.gallery__halo');
        if (halo) {
            gsap.to(halo, { yPercent: 18, rotate: 12, ease: 'none', scrollTrigger: { trigger: gallery, start: 'top top', end: 'bottom top', scrub: true } });
        }

        if (fine && !lite) {
            const chips = [...stage.querySelectorAll('.gallery__ribbon, .gallery__hint')];
            const imgX = gsap.quickTo(stage.querySelectorAll('[data-gallery-slide]'), 'x', { duration: 0.9, ease: 'power3' });
            const imgY = gsap.quickTo(stage.querySelectorAll('[data-gallery-slide]'), 'y', { duration: 0.9, ease: 'power3' });
            const chipX = chips.length ? gsap.quickTo(chips, 'x', { duration: 0.7, ease: 'power3' }) : null;
            const chipY = chips.length ? gsap.quickTo(chips, 'y', { duration: 0.7, ease: 'power3' }) : null;
            stage.addEventListener('pointermove', (e) => {
                if (e.pointerType !== 'mouse') return;
                const r = stage.getBoundingClientRect();
                const px = (e.clientX - r.left) / r.width - 0.5;
                const py = (e.clientY - r.top) / r.height - 0.5;
                imgX(px * -14); imgY(py * -14);
                chipX?.(px * 22); chipY?.(py * 22);
            });
            stage.addEventListener('pointerleave', () => { imgX(0); imgY(0); chipX?.(0); chipY?.(0); });
        }
    }

    // Price: count down from the regular price (or up from zero) and pop the savings.
    const amount = document.querySelector('.pdp__info .price__amt[data-count]');
    if (amount) countUp(amount, { duration: 1.2, delay: 0.25 });
    const pops = document.querySelectorAll('.pdp__info .price .pill--deal, .pdp__info .price__save');
    if (pops.length) {
        gsap.from(pops, { scale: 0.4, opacity: 0, duration: 0.8, ease: 'back.out(2.4)', stagger: 0.12, delay: 0.9, clearProps: 'transform' });
    }

    // Related rail: cards slide in from the right when the rail comes into view.
    const rail = document.querySelector('[data-drag-rail]');
    if (rail && rail.getBoundingClientRect().top > window.innerHeight * 0.9) {
        const cards = [...rail.children];
        gsap.set(cards, { x: 90, opacity: 0 });
        ScrollTrigger.create({
            trigger: rail, start: 'top 88%', once: true,
            onEnter: () => gsap.to(cards, { x: 0, opacity: 1, duration: 0.9, ease: 'power3.out', stagger: lite ? 0.04 : 0.08, clearProps: 'transform,opacity' }),
        });
    }
}
