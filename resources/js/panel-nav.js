/**
 * Panel staf: laci menu di HP (tombol, latar gelap, Esc) dan pintasan "/" ke kotak cari tiket.
 */
export function initPanelNav() {
    const drawer = document.querySelector('[data-panel-drawer]');
    const toggle = document.querySelector('[data-panel-drawer-toggle]');
    const backdrop = document.querySelector('[data-panel-drawer-backdrop]');

    const setOpen = (open) => {
        drawer.toggleAttribute('data-open', open);
        backdrop.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        document.body.classList.toggle('overflow-hidden', open);
    };

    if (drawer && toggle && backdrop) {
        toggle.addEventListener('click', () => setOpen(!drawer.hasAttribute('data-open')));
        backdrop.addEventListener('click', () => setOpen(false));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && drawer.hasAttribute('data-open')) {
                setOpen(false);
                toggle.focus();
            }
        });
    }

    const search = document.querySelector('[data-search-shortcut]');
    if (!search) return;
    document.addEventListener('keydown', (event) => {
        const typing = event.target.closest('input, textarea, select, [contenteditable="true"]');
        if (event.key !== '/' || typing || event.ctrlKey || event.metaKey || event.altKey) return;
        event.preventDefault();
        search.focus();
        search.select();
    });
}
