// Shop / category / search: the filter bar compacts once the banner has scrolled away; the banner art
// floats at depth (shared backdrop); cards cascade (shared batch, including "Load more" appends).
export default function shop({ ScrollTrigger, gsap, fine, lite }) {
    const hero = document.querySelector('.listing-hero');
    const bar = document.querySelector('[data-filterbar]');
    if (hero && bar) {
        ScrollTrigger.create({
            trigger: hero,
            start: 'bottom top+=90',
            end: 'max',
            onToggle: (self) => bar.classList.toggle('is-compact', self.isActive),
        });
    }

    // The category art card tilts toward the pointer (desktop).
    const art = document.querySelector('.listing-hero__art');
    if (art && fine && !lite) {
        const rx = gsap.quickTo(art, 'rotateX', { duration: 0.8, ease: 'power3' });
        const ry = gsap.quickTo(art, 'rotateY', { duration: 0.8, ease: 'power3' });
        gsap.set(art, { transformPerspective: 900 });
        hero.addEventListener('pointermove', (e) => {
            const r = hero.getBoundingClientRect();
            ry(((e.clientX - r.left) / r.width - 0.5) * 14);
            rx(-((e.clientY - r.top) / r.height - 0.5) * 10);
        });
        hero.addEventListener('pointerleave', () => { rx(0); ry(0); });
    }
}
