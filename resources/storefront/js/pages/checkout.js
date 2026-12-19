// Checkout stays calm: native scroll, no cursor effects, field groups rise in with CSS only. The one motion
// here: when the delivery fee changes, the fee and totals count to their new values (checkout.js has
// already written the final text; the tween ends on it).
export default function checkout({ tweenMoney }) {
    document.addEventListener('sf:quote', (e) => {
        const { changes = [] } = e.detail || {};
        changes.forEach(({ el, from, to }) => tweenMoney(el, from, to));
    });
}
