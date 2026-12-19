// Depth parallax: every [data-parallax="depth"] layer moves with scroll (and the pointer on desktop)
// in proportion to its data-depth (0 = still, 1 = most movement).
export function initParallax({ gsap, ScrollTrigger, lite }) {
    const layers = [...document.querySelectorAll('[data-parallax="depth"]')];
    if (!layers.length) return;
    const hero = layers[0].closest('section') || document.body;

    layers.forEach((layer) => {
        const depth = Number(layer.dataset.depth || 0.3);
        gsap.to(layer, {
            yPercent: depth * -60,
            ease: 'none',
            scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: lite ? true : 0.6 },
        });
    });

    // The headline drifts slower than the cut-outs and fades as you leave the hero.
    const content = hero.querySelector('.hero__content');
    if (content) {
        gsap.to(content, {
            yPercent: 18, opacity: 0.2, ease: 'none',
            scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true },
        });
    }

    if (lite || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

    // Pointer parallax with quickTo (x/y are separate from the scroll-driven yPercent).
    const movers = layers.map((layer) => ({
        depth: Number(layer.dataset.depth || 0.3),
        x: gsap.quickTo(layer, 'x', { duration: 0.9, ease: 'power3' }),
        y: gsap.quickTo(layer, 'y', { duration: 0.9, ease: 'power3' }),
    }));
    hero.addEventListener('pointermove', (e) => {
        const r = hero.getBoundingClientRect();
        const px = (e.clientX - r.left) / r.width - 0.5;
        const py = (e.clientY - r.top) / r.height - 0.5;
        movers.forEach((m) => { m.x(px * m.depth * -70); m.y(py * m.depth * -50); });
    });
    hero.addEventListener('pointerleave', () => movers.forEach((m) => { m.x(0); m.y(0); }));
    ScrollTrigger.refresh();
}
