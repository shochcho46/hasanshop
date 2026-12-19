// Cart: lines stagger in ([data-enter="children"]), totals count up ([data-count], shared), the empty state
// floats (CSS), and removing a line collapses it before the normal form POST goes through.
export default function cart({ gsap }) {
    document.querySelectorAll('.line form').forEach((form) => {
        const method = form.querySelector('input[name="_method"]');
        if (!method || method.value.toUpperCase() !== 'DELETE') return;
        form.addEventListener('submit', (e) => {
            if (form.dataset.leaving) return;
            const line = form.closest('.line');
            if (!line) return;
            e.preventDefault();
            form.dataset.leaving = '1';
            const go = () => HTMLFormElement.prototype.submit.call(form);
            const failsafe = setTimeout(go, 700);
            gsap.fromTo(line, { clipPath: 'inset(0% 0% 0% 0% round 24px)' }, {
                opacity: 0, x: -36, scale: 0.97, clipPath: 'inset(0% 0% 0% 100% round 24px)', duration: 0.42, ease: 'power2.in',
                onComplete: () => { clearTimeout(failsafe); go(); },
            });
        });
    });
}
