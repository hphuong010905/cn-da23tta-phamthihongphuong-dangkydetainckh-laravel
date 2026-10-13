// UI-only mobile navigation. No credentials, requests, or persistent storage.
const menu = document.querySelector('[data-prototype-menu]');
const menuTrigger = document.querySelector('[data-prototype-menu-open]');

if (menu instanceof HTMLDialogElement && menuTrigger) {
    menuTrigger.addEventListener('click', () => {
        menu.showModal();
        menuTrigger.setAttribute('aria-expanded', 'true');
    });

    menu.querySelector('[data-prototype-menu-close]')?.addEventListener('click', () => menu.close());

    menu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => menu.close());
    });

    menu.addEventListener('close', () => {
        menuTrigger.setAttribute('aria-expanded', 'false');
    });

    menu.addEventListener('click', (event) => {
        if (event.target !== menu) return;

        const bounds = menu.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right
            || event.clientY < bounds.top || event.clientY > bounds.bottom) {
            menu.close();
        }
    });

    // Restore page scrolling if a mobile menu is open during a desktop resize.
    window.matchMedia('(min-width: 64rem)').addEventListener('change', (event) => {
        if (event.matches && menu.open) menu.close();
    });
}
