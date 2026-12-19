// 3D tilt on product cards and magnetic buttons: fine pointers only, never with reduced motion.
export function initTilt(root = document) {
    root.querySelectorAll('[data-tilt]').forEach((card) => {
        if (card.dataset.tiltReady) return;
        card.dataset.tiltReady = '1';
        let frame = 0;
        card.addEventListener('pointermove', (e) => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                const r = card.getBoundingClientRect();
                const x = (e.clientX - r.left) / r.width - 0.5;
                const y = (e.clientY - r.top) / r.height - 0.5;
                card.classList.add('is-tilting');
                card.style.setProperty('--ry', `${(x * 8).toFixed(2)}deg`);
                card.style.setProperty('--rx', `${(-y * 8).toFixed(2)}deg`);
            });
        });
        card.addEventListener('pointerleave', () => {
            cancelAnimationFrame(frame);
            card.classList.remove('is-tilting');
            card.style.setProperty('--ry', '0deg');
            card.style.setProperty('--rx', '0deg');
        });
    });

    root.querySelectorAll('[data-magnetic]').forEach((el) => {
        if (el.dataset.magneticReady) return;
        el.dataset.magneticReady = '1';
        el.addEventListener('pointermove', (e) => {
            const r = el.getBoundingClientRect();
            const x = e.clientX - (r.left + r.width / 2);
            const y = e.clientY - (r.top + r.height / 2);
            el.style.transform = `translate(${x * 0.25}px, ${y * 0.35}px)`;
        });
        el.addEventListener('pointerleave', () => { el.style.transform = ''; });
    });
}
