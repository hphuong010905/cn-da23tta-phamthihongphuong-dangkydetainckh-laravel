import './bootstrap';
import './prototype';
import './review-result-attachments';
import './project-progress';

const portalHeader = document.querySelector('[data-portal-header]');
const accountMenu = portalHeader?.querySelector('[data-portal-account-menu]');

if (accountMenu) {
    document.addEventListener('click', (event) => {
        if (accountMenu.open && !accountMenu.contains(event.target)) {
            accountMenu.open = false;
        }
    });

    accountMenu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && accountMenu.open) {
            accountMenu.open = false;
            accountMenu.querySelector('summary').focus();
        }
    });
}

portalHeader?.addEventListener('click', (event) => {
    const link = event.target.closest('[data-portal-menu] a[href]');

    if (link?.hash && link.origin === location.origin && link.pathname === location.pathname) {
        const menu = link.closest('details');
        menu.open = false;
        menu.querySelector('summary').focus({ preventScroll: true });
    }
});

for (const button of document.querySelectorAll('[data-password-visibility]')) {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const showIcon = button.querySelector('[data-password-show-icon]');
    const hideIcon = button.querySelector('[data-password-hide-icon]');

    if (!(input instanceof HTMLInputElement) || !showIcon || !hideIcon) {
        continue;
    }

    button.hidden = false;
    button.addEventListener('click', () => {
        const showPassword = input.type === 'password';
        const action = showPassword ? 'Ẩn' : 'Hiện';
        const label = `${action} ${button.dataset.passwordVisibility}`;

        input.type = showPassword ? 'text' : 'password';
        showIcon.toggleAttribute('hidden', showPassword);
        hideIcon.toggleAttribute('hidden', !showPassword);
        button.setAttribute('aria-label', label);
        button.title = label;
    });
}
