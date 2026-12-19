// Tracking (and the account order history): the timeline line draws with scroll and each step pops when the
// line reaches it. If the page is too short to scroll, the line draws over time instead.
export function drawTimelines({ gsap, ScrollTrigger }) {
    document.querySelectorAll('[data-timeline-draw]').forEach((wrap) => {
        const line = wrap.querySelector('.tl__line');
        const list = wrap.querySelector('.timeline');
        if (!line || !list) return;
        const items = [...list.children];
        wrap.classList.add('tl--js');
        const marks = () => items.map((li) => (li.offsetTop + 8) / Math.max(1, list.offsetHeight));
        let stops = marks();
        const reach = (p) => items.forEach((li, i) => li.classList.toggle('is-reached', p >= stops[i] - 0.02));
        gsap.set(line, { scaleY: 0, transformOrigin: '50% 0%' });
        reach(0);

        const tween = gsap.to(line, {
            scaleY: 1, ease: 'none',
            onUpdate() { reach(this.progress()); },
            scrollTrigger: { trigger: list, start: 'clamp(top 80%)', end: 'clamp(bottom 55%)', scrub: 0.5, onRefresh: () => { stops = marks(); } },
        });
        // Too short to scrub? Draw it over time instead.
        const st = tween.scrollTrigger;
        if (!st || st.end - st.start < 60) {
            st?.kill();
            tween.kill();
            gsap.to(line, { scaleY: 1, duration: 1.2, ease: 'power2.inOut', delay: 0.3, onUpdate() { reach(this.progress()); }, onComplete: () => reach(1) });
        }
        ScrollTrigger.addEventListener('refresh', () => { stops = marks(); });
    });
}

export default function track(ctx) {
    drawTimelines(ctx);
}
