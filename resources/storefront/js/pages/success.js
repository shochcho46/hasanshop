// Success: the order-number ticket flips in ([data-enter="flip"], shared); the aurora behind the
// celebration is a parallax backdrop (shared); the check mark gets a soft halo pulse.
export default function success({ gsap }) {
    const check = document.querySelector('.celebrate__check');
    if (check) gsap.fromTo(check, { boxShadow: '0 0 0 0 rgba(18,181,166,.55)' }, { boxShadow: '0 0 0 28px rgba(18,181,166,0)', duration: 1.4, delay: 0.5, repeat: 2, ease: 'power2.out' });
}
