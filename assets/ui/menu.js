/**
 * Closes <details data-menu> dropdowns on outside click and on Escape.
 * Opening and toggling stay native to <details>/<summary>.
 */
const closeMenus = (except = null) => {
    document.querySelectorAll('details[data-menu][open]').forEach((menu) => {
        if (menu !== except) {
            menu.removeAttribute('open');
        }
    });
};

document.addEventListener('click', (event) => {
    const target = event.target;
    const menu = target instanceof Element ? target.closest('details[data-menu]') : null;

    closeMenus(menu);
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    const open = document.querySelector('details[data-menu][open]');
    if (!open) {
        return;
    }

    open.removeAttribute('open');
    open.querySelector('summary')?.focus();
});
