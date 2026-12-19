// "Drop-in-the-bag" add-to-cart effect (Web Animations API, no GSAP dependency):
// a big aurora shopping bag (with the store logo) pops up in the centre of the screen, the product image drops INTO it
// (it passes between the bag's back and front layers), the bag gulps and hops, then flies on an arc
// into the cart icon, which catches it. Pure decoration: it always resolves, always cleans up its DOM,
// and is skipped entirely with reduced motion.
import { reducedMotion } from './env.js';

const SVG_NS = 'http://www.w3.org/2000/svg';
const SPARK_COLOURS = ['#FF8A1F', '#E6357A', '#6C3CE9', '#12B5A6', '#E9C46A', '#FF8A1F', '#E6357A', '#12B5A6'];
const MAX_RUNTIME = 4500; // never hold the cart flow longer than this (e.g. a backgrounded tab)
const SPRING = 'cubic-bezier(.34,1.56,.64,1)';
let uid = 0;

function svgEl(name, attrs = {}) {
    const node = document.createElementNS(SVG_NS, name);
    Object.entries(attrs).forEach(([key, value]) => node.setAttribute(key, value));
    return node;
}

function svgRoot() {
    return svgEl('svg', { viewBox: '0 0 64 64', width: '100%', height: '100%', focusable: 'false' });
}

/** Back layer: handles + the dark inside of the bag's mouth (sits behind the product). */
function bagBack() {
    const svg = svgRoot();
    const handles = svgEl('g', { class: 'bagfx__handles' });
    handles.appendChild(svgEl('path', {
        d: 'M22 24v-8a10 10 0 0 1 20 0v8', fill: 'none', stroke: '#0E0B16', 'stroke-width': '3.2', 'stroke-linecap': 'round',
    }));
    svg.appendChild(handles);
    svg.appendChild(svgEl('path', { d: 'M10 23h44l-1.2 10H11.2Z', fill: '#2A1036' }));
    svg.appendChild(svgEl('ellipse', { cx: '32', cy: '23', rx: '22', ry: '4.2', fill: '#3A1747' }));
    return svg;
}

/** Front layer: the gradient body (sits in front of the product, hiding it once it is "in"). */
function bagFront() {
    const id = `bagfx-grad-${++uid}`;
    const svg = svgRoot();
    const defs = svgEl('defs');
    const grad = svgEl('linearGradient', { id, x1: '0', y1: '0', x2: '1', y2: '1' });
    [['0', '#FF8A1F'], ['.45', '#E6357A'], ['.8', '#6C3CE9'], ['1', '#12B5A6']].forEach(([offset, colour]) => {
        grad.appendChild(svgEl('stop', { offset, 'stop-color': colour }));
    });
    defs.appendChild(grad);
    svg.appendChild(defs);
    // Body starts slightly below the mouth so the back lip shows above it.
    svg.appendChild(svgEl('path', {
        d: 'M10.4 25.5h43.2l-3.2 30A4.5 4.5 0 0 1 45.9 60H18.1a4.5 4.5 0 0 1-4.5-4.5Z', fill: `url(#${id})`,
    }));
    svg.appendChild(svgEl('path', { d: 'M10.4 25.5h43.2', stroke: 'rgba(255,255,255,.55)', 'stroke-width': '1.6', 'stroke-linecap': 'round' }));
    svg.appendChild(svgEl('path', { d: 'M15 30v22', stroke: 'rgba(255,255,255,.28)', 'stroke-width': '2', 'stroke-linecap': 'round' }));
    return svg;
}

/** The store's brand for the front of the bag: the header logo image, or the brand mark + store name. */
function brandBadge() {
    const badge = document.createElement('div');
    badge.className = 'bagfx__logo';
    const logo = document.querySelector('.hdr .brand__logo');
    const src = logo ? (logo.currentSrc || logo.src) : '';
    if (src) {
        const img = document.createElement('img');
        img.src = src;
        img.alt = '';
        img.decoding = 'async';
        badge.appendChild(img);
    } else {
        const mark = document.createElement('span');
        mark.className = 'bagfx__logo-mark';
        badge.appendChild(mark);
        const name = document.createElement('span');
        name.className = 'bagfx__logo-name';
        name.textContent = (document.querySelector('.hdr .brand__name')?.textContent || '').trim();
        if (name.textContent) badge.appendChild(name);
    }
    return badge;
}

const center = (rect) => ({ x: rect.left + rect.width / 2, y: rect.top + rect.height / 2 });
const clamp = (value, min, max) => Math.min(Math.max(value, min), max);
const at = (x, y) => `translate(${x}px, ${y}px)`;
const done = (animation) => (animation ? animation.finished.catch(() => {}) : Promise.resolve());
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

function catchAt(node) {
    if (!node) return;
    node.classList.remove('is-catch');
    void node.offsetWidth; // restart the animation on rapid repeats
    node.classList.add('is-catch');
    const clear = () => node.classList.remove('is-catch');
    node.addEventListener('animationend', clear, { once: true });
    setTimeout(clear, 1000);
}

function makeLayer(className, child, size, x, y) {
    const wrap = document.createElement('div');
    wrap.className = `bagfx__bag ${className}`;
    Object.assign(wrap.style, { width: `${size}px`, height: `${size}px`, transform: at(x, y) });
    const body = document.createElement('div');
    body.className = 'bagfx__body';
    body.appendChild(child);
    wrap.appendChild(body);
    return { wrap, body };
}

async function run(layer, source, target, lite) {
    const vw = window.innerWidth;
    const vh = window.innerHeight;
    // Big and centre stage: up to 300px on desktop, about half the screen width on phones.
    const size = Math.round(vw < 768 ? Math.min(230, vw * 0.58, vh * 0.36) : Math.min(300, vh * 0.42));
    const half = size / 2;

    const catchNode = target.querySelector('.tabbar__icon') || target;
    const from = source.getBoundingClientRect();
    const to = catchNode.getBoundingClientRect();
    const start = center(from);
    const end = center(to);
    const isImage = source.tagName === 'IMG';

    // The bag appears in the centre of the screen.
    const bag = { x: vw / 2, y: vh / 2 };
    const bagX = bag.x - half;
    const bagY = bag.y - half;

    // ----- Elements: scrim, back layer, product, front layer (in this stacking order) -----
    const scrim = document.createElement('div');
    scrim.className = 'bagfx__scrim';
    layer.appendChild(scrim);
    scrim.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 320, easing: 'ease-out', fill: 'forwards' });

    const back = makeLayer('bagfx__bag--back', bagBack(), size, bagX, bagY);
    const front = makeLayer('bagfx__bag--front', bagFront(), size, bagX, bagY);
    front.wrap.style.setProperty('--bag', `${size}px`);
    front.body.appendChild(brandBadge());
    const bodies = [back.body, front.body];
    const wraps = [back.wrap, front.wrap];

    const src = isImage ? (source.currentSrc || source.src) : '';
    let item;
    let w;
    let h;
    if (src) {
        w = Math.min(from.width, 260);
        h = from.height * (w / from.width);
        item = document.createElement('img');
        item.alt = '';
        item.decoding = 'async';
        item.src = src;
        item.className = 'bagfx__item';
    } else {
        w = h = 34;
        item = document.createElement('div');
        item.className = 'bagfx__item bagfx__item--dot';
    }
    Object.assign(item.style, { width: `${w}px`, height: `${h}px` });
    const itemAt = (x, y) => at(x - w / 2, y - h / 2);
    item.style.transform = itemAt(start.x, start.y);

    layer.appendChild(back.wrap);
    layer.appendChild(item);
    layer.appendChild(front.wrap);

    const both = (keyframes, options) => bodies.map((b) => b.animate(keyframes, options))[1];

    // ----- 1. Pop in, handles opening wide -----
    both([
        { transform: 'scale(0) rotate(-16deg)', opacity: 0 },
        { transform: 'scale(1.12) rotate(5deg)', opacity: 1, offset: 0.6 },
        { transform: 'scale(.97) rotate(-2deg)', opacity: 1, offset: 0.82 },
        { transform: 'scale(1) rotate(0)', opacity: 1 },
    ], { duration: 480, easing: 'ease-out', fill: 'backwards' });
    const handles = back.body.querySelector('.bagfx__handles');
    handles?.animate([{ transform: 'scale(1,1)' }, { transform: 'scale(1.22,.92)' }], { duration: 380, delay: 200, easing: SPRING, fill: 'forwards' });

    // ----- 2. The product lifts off the card and drops into the mouth -----
    const mouth = { x: bag.x, y: bag.y - size * 0.14 };
    const fitScale = (size * 0.62) / Math.max(w, h); // product width just narrower than the bag opening
    const liftY = Math.max(Math.min(start.y, mouth.y) - Math.max(70, h * 0.35), 40);
    await done(item.animate([
        { transform: `${itemAt(start.x, start.y)} scale(1) rotate(0)`, borderRadius: '18px', offset: 0 },
        { transform: `${itemAt(start.x, start.y - 14)} scale(1.04) rotate(-2deg)`, borderRadius: '18px', offset: 0.14 },
        { transform: `${itemAt(mouth.x + (start.x - mouth.x) * 0.3, liftY)} scale(${Math.max(fitScale * 1.25, Math.min(1, fitScale * 2))}) rotate(-9deg)`, borderRadius: '20px', offset: 0.5 },
        { transform: `${itemAt(mouth.x, mouth.y - size * 0.28)} scale(${fitScale}) rotate(4deg)`, borderRadius: '16px', opacity: 1, offset: 0.78 },
        { transform: `${itemAt(mouth.x, mouth.y + size * 0.16)} scale(${fitScale * 0.92}) rotate(0deg)`, borderRadius: '16px', opacity: 1, offset: 0.92 },
        { transform: `${itemAt(mouth.x, mouth.y + size * 0.26)} scale(${fitScale * 0.85}) rotate(0deg)`, borderRadius: '16px', opacity: 0, offset: 1 },
    ], { duration: lite ? 700 : 900, delay: 260, easing: 'cubic-bezier(.45,0,.25,1)', fill: 'forwards' }));
    item.remove();

    // ----- 3. Gulp: squash and stretch, handles close, sparkles -----
    const gulp = both([
        { transform: 'scale(1,1)' },
        { transform: 'scale(1.2,.8) translateY(8%)', offset: 0.3 },
        { transform: 'scale(.9,1.12) translateY(-5%)', offset: 0.62 },
        { transform: 'scale(1.03,.97)', offset: 0.82 },
        { transform: 'scale(1,1)' },
    ], { duration: 420, easing: 'ease-out' });
    handles?.animate([{ transform: 'scale(1.22,.92)' }, { transform: 'scale(.7,1.1)' }], { duration: 300, easing: SPRING, fill: 'forwards' });
    if (!lite) {
        SPARK_COLOURS.forEach((colour, i) => {
            const spark = document.createElement('i');
            spark.className = 'bagfx__spark';
            spark.style.background = colour;
            spark.style.color = colour;
            const sx = mouth.x - 5;
            const sy = mouth.y - 5;
            spark.style.transform = at(sx, sy);
            layer.appendChild(spark);
            const angle = (-165 + (i * 150) / (SPARK_COLOURS.length - 1)) * (Math.PI / 180);
            const dist = size * (0.55 + (i % 3) * 0.15);
            spark.animate([
                { transform: `${at(sx, sy)} scale(.3)`, opacity: 1 },
                { transform: `${at(sx + Math.cos(angle) * dist, sy + Math.sin(angle) * dist)} scale(1.1)`, opacity: 0.9, offset: 0.7 },
                { transform: `${at(sx + Math.cos(angle) * dist * 1.1, sy + Math.sin(angle) * dist * 1.1 + 10)} scale(.6)`, opacity: 0 },
            ], { duration: 700, easing: 'cubic-bezier(.2,.8,.3,1)', fill: 'forwards' });
        });
    }
    await done(gulp);

    // ----- 4. A happy hop -----
    await done(both([
        { transform: 'translateY(0) rotate(0)' },
        { transform: 'translateY(-16%) rotate(-6deg)', offset: 0.45 },
        { transform: 'translateY(0) rotate(4deg)', offset: 0.8 },
        { transform: 'translateY(0) rotate(0)' },
    ], { duration: 420, easing: 'ease-in-out' }));

    // ----- 5. Fly on an arc to the cart icon, shrinking to the icon's size -----
    const iconScale = clamp(Math.max(to.width, to.height) / size, 0.06, 0.5);
    scrim.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 600, easing: 'ease-in', fill: 'forwards' });
    const peak = {
        x: bag.x + (end.x - bag.x) * 0.5,
        y: clamp(Math.min(bag.y, end.y) - 120, half * 0.6, vh - half),
    };
    const flightFrames = [
        { transform: `${at(bagX, bagY)} scale(1) rotate(0)`, opacity: 1 },
        { transform: `${at(peak.x - half, peak.y - half)} scale(.5) rotate(-14deg)`, opacity: 1, offset: 0.5 },
        { transform: `${at(end.x - half, end.y - half)} scale(${iconScale * 1.3}) rotate(10deg)`, opacity: 1, offset: 0.86 },
        { transform: `${at(end.x - half, end.y - half)} scale(${iconScale}) rotate(0)`, opacity: 0 },
    ];
    const flight = wraps.map((wrap) => wrap.animate(flightFrames, { duration: 780, easing: 'cubic-bezier(.5,0,.25,1)', fill: 'forwards' }))[1];
    // Catch slightly before the bag fully fades, so the icon reacts as it lands.
    await sleep(680);
    catchAt(catchNode);
    await done(flight);
}

/**
 * Animate `source` (product image, or the add button as a fallback) into a bag that flies to `target`
 * (the visible [data-cart-open] link). Always resolves; never throws.
 */
export function flyToBag(source, target, { lite = false } = {}) {
    if (!source || !target || reducedMotion || document.documentElement.classList.contains('motion-off')
        || typeof Element.prototype.animate !== 'function') {
        return Promise.resolve();
    }
    const layer = document.createElement('div');
    layer.className = 'bagfx';
    layer.setAttribute('aria-hidden', 'true');
    document.body.appendChild(layer);

    const work = run(layer, source, target, lite).catch(() => {});
    return Promise.race([work, sleep(MAX_RUNTIME)]).finally(() => layer.remove());
}
