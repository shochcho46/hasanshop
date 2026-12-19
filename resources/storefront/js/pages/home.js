// Home: multi-layer hero parallax, hero intro, pinned category rail (desktop), scroll-velocity marquee.
import { initParallax } from '../parallax.js';
import { initHeroIntro, initPinnedRail, initVelocityMarquee } from '../reveal.js';

export default function home(ctx) {
    initHeroIntro(ctx);
    initParallax(ctx);
    initPinnedRail(ctx);
    initVelocityMarquee(ctx);
}
