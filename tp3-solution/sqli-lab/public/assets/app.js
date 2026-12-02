/**
 * Scripts légers pour l'ergonomie de sqli-lab (Vanilla JS).
 * Remplissage rapide des payloads de test et bascule de mode.
 */
document.addEventListener('DOMContentLoaded', () => {
    const payloadButtons = document.querySelectorAll('[data-payload]');

    payloadButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-target');
            const payload = btn.getAttribute('data-payload') ?? '';
            const input = targetId ? document.getElementById(targetId) : null;

            if (input) {
                input.value = payload;
                input.focus();
            }

            const secondaryTarget = btn.getAttribute('data-target-2');
            const secondaryPayload = btn.getAttribute('data-payload-2');
            if (secondaryTarget && secondaryPayload !== null) {
                const input2 = document.getElementById(secondaryTarget);
                if (input2) {
                    input2.value = secondaryPayload;
                }
            }
        });
    });
});
