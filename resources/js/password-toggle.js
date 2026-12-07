/**
 * Tombol mata untuk melihat / menyembunyikan kata sandi.
 *
 * Markup contract: <button type="button" data-password-toggle aria-controls="id-input" hidden>
 * berisi [data-icon-show] dan [data-icon-hide]. Tombol tetap tersembunyi tanpa JavaScript.
 */
export function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        if (!input) {
            return;
        }

        button.hidden = false;
        button.addEventListener('click', () => {
            const isVisible = input.type === 'text';
            input.type = isVisible ? 'password' : 'text';
            button.setAttribute('aria-pressed', String(!isVisible));
            button.setAttribute('aria-label', isVisible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
            button.querySelector('[data-icon-show]').classList.toggle('hidden', !isVisible);
            button.querySelector('[data-icon-hide]').classList.toggle('hidden', isVisible);
            input.focus();
        });
    });
}
