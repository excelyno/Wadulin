/**
 * Menu dropdown dan menu HP berbasis <details data-dropdown>: tetap jalan tanpa JavaScript,
 * dan dengan JavaScript hanya satu yang terbuka, tertutup saat klik di luar atau Esc.
 */
export function initSiteNav() {
    const menus = [...document.querySelectorAll('details[data-dropdown]')];
    if (!menus.length) return;

    const closeAll = (except) => menus.forEach((menu) => {
        if (menu !== except) menu.open = false;
    });

    menus.forEach((menu) => menu.addEventListener('toggle', () => {
        if (menu.open) closeAll(menu);
    }));

    document.addEventListener('click', (event) => {
        if (!menus.some((menu) => menu.contains(event.target))) closeAll();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const open = menus.find((menu) => menu.open);
        if (!open) return;
        open.open = false;
        open.querySelector('summary')?.focus();
    });
}
