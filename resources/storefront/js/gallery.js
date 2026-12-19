// Product gallery: thumbs, swipe between images, and a zoom lightbox (tap/click to zoom, drag to pan,
// pinch on touch). Esc closes the native <dialog>. Without JS the image links open the full-size file.
import { escapeHtml, t } from './env.js';
export function initGallery() {
    const gallery = document.querySelector('[data-gallery]');
    if (!gallery) return;
    const slides = [...gallery.querySelectorAll('[data-gallery-slide]')];
    const thumbs = [...gallery.querySelectorAll('[data-gallery-thumb]')];
    const stage = gallery.querySelector('[data-gallery-stage]');
    let index = 0;

    const show = (i) => {
        index = (i + slides.length) % slides.length;
        slides.forEach((s, j) => { s.hidden = j !== index; s.classList.toggle('is-active', j === index); });
        thumbs.forEach((t, j) => { t.classList.toggle('is-active', j === index); t.setAttribute('aria-current', j === index ? 'true' : 'false'); });
    };

    thumbs.forEach((thumb, i) => thumb.addEventListener('click', (e) => { e.preventDefault(); show(i); }));

    // Swipe (pointer events, horizontal only).
    let startX = null;
    let swiped = false;
    stage.addEventListener('pointerdown', (e) => { startX = e.clientX; swiped = false; });
    stage.addEventListener('pointerup', (e) => {
        if (startX === null || slides.length < 2) return;
        const dx = e.clientX - startX;
        if (Math.abs(dx) > 40) { swiped = true; show(index + (dx < 0 ? 1 : -1)); }
        startX = null;
    });

    // Lightbox.
    const dialog = document.createElement('dialog');
    dialog.className = 'lightbox';
    dialog.setAttribute('aria-label', t('image_viewer', 'Image viewer'));
    dialog.innerHTML = `
        <button type="button" class="lightbox__close" aria-label="${escapeHtml(t('close', 'Close'))}">&times;</button>
        ${slides.length > 1 ? `<button type="button" class="lightbox__nav lightbox__nav--prev" aria-label="${escapeHtml(t('previous_image', 'Previous image'))}">&rarr;</button><button type="button" class="lightbox__nav lightbox__nav--next" aria-label="${escapeHtml(t('next_image', 'Next image'))}">&rarr;</button>` : ''}
        <img class="lightbox__img" alt="">`;
    document.body.appendChild(dialog);
    const img = dialog.querySelector('.lightbox__img');
    let scale = 1;
    let tx = 0;
    let ty = 0;
    const apply = () => {
        img.style.transform = `translate(${tx}px, ${ty}px) scale(${scale})`;
        dialog.classList.toggle('is-zoomed', scale > 1);
    };
    const reset = () => { scale = 1; tx = 0; ty = 0; apply(); };
    const load = () => {
        const link = slides[index].querySelector('[data-gallery-zoom]');
        img.src = link.getAttribute('href');
        img.alt = slides[index].querySelector('img')?.alt || '';
        reset();
    };

    gallery.querySelectorAll('[data-gallery-zoom]').forEach((link) => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            if (swiped || typeof dialog.showModal !== 'function') return;
            load();
            dialog.showModal();
        });
    });
    dialog.querySelector('.lightbox__close').addEventListener('click', () => dialog.close());
    dialog.querySelector('.lightbox__nav--prev')?.addEventListener('click', () => { show(index - 1); load(); });
    dialog.querySelector('.lightbox__nav--next')?.addEventListener('click', () => { show(index + 1); load(); });
    dialog.addEventListener('close', reset);

    img.addEventListener('click', (e) => {
        if (scale > 1) { reset(); return; }
        const r = img.getBoundingClientRect();
        scale = 2.2;
        tx = (r.left + r.width / 2 - e.clientX) * (scale - 1);
        ty = (r.top + r.height / 2 - e.clientY) * (scale - 1);
        apply();
    });

    // Pan with one pointer while zoomed; pinch with two touches.
    const pointers = new Map();
    let pinchStart = null;
    img.addEventListener('pointerdown', (e) => { pointers.set(e.pointerId, e); img.setPointerCapture(e.pointerId); });
    img.addEventListener('pointermove', (e) => {
        const previous = pointers.get(e.pointerId);
        if (!previous) return;
        pointers.set(e.pointerId, e);
        if (pointers.size === 2) {
            const [a, b] = [...pointers.values()];
            const distance = Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);
            if (pinchStart === null) pinchStart = { distance, scale };
            scale = Math.min(4, Math.max(1, pinchStart.scale * (distance / pinchStart.distance)));
            apply();
        } else if (scale > 1) {
            tx += e.clientX - previous.clientX;
            ty += e.clientY - previous.clientY;
            apply();
        }
    });
    const end = (e) => { pointers.delete(e.pointerId); if (pointers.size < 2) pinchStart = null; };
    img.addEventListener('pointerup', end);
    img.addEventListener('pointercancel', end);
}
