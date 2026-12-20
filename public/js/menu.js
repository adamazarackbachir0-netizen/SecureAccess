document.addEventListener('DOMContentLoaded', () => {
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebar = document.getElementById('app-sidebar');
    const sidebarBackdrop = document.getElementById('sidebar-backdrop');
    if (sidebarToggle && sidebar && sidebarBackdrop) {
        const mobileLayout = window.matchMedia('(max-width: 820px)');
        const sidebarIcon = sidebarToggle.querySelector('i');

        const setSidebarOpen = (open, restoreFocus = false) => {
            const visible = mobileLayout.matches && open;
            document.body.classList.toggle('sidebar-open', visible);
            sidebarBackdrop.hidden = !visible;
            sidebarToggle.setAttribute('aria-expanded', String(visible));
            sidebarToggle.setAttribute('aria-label', visible ? 'Fermer le menu' : 'Afficher le menu');
            sidebar.setAttribute('aria-hidden', String(mobileLayout.matches && !visible));
            if ('inert' in sidebar) {
                sidebar.inert = mobileLayout.matches && !visible;
            }
            if (sidebarIcon) {
                sidebarIcon.classList.toggle('fa-bars', !visible);
                sidebarIcon.classList.toggle('fa-xmark', visible);
            }
            if (restoreFocus) {
                sidebarToggle.focus();
            }
        };

        setSidebarOpen(false);
        sidebarToggle.addEventListener('click', () => {
            setSidebarOpen(sidebarToggle.getAttribute('aria-expanded') !== 'true');
        });
        sidebarBackdrop.addEventListener('click', () => setSidebarOpen(false, true));
        sidebar.addEventListener('click', (event) => {
            if (mobileLayout.matches && event.target.closest('.sidebar-nav a, .sidebar-logout button')) {
                setSidebarOpen(false);
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && sidebarToggle.getAttribute('aria-expanded') === 'true') {
                setSidebarOpen(false, true);
            }
        });
        mobileLayout.addEventListener('change', () => setSidebarOpen(false));
    }

    const button = document.querySelector('.menu-button[aria-controls]');
    const menu = button ? document.getElementById(button.getAttribute('aria-controls')) : null;
    if (!button || !menu) {
        return;
    }

    const icon = button.querySelector('.menu-button-icon');
    const supportsPopover = Object.hasOwn(HTMLElement.prototype, 'popover');
    const supportsAnchor = typeof CSS !== 'undefined'
        && typeof CSS.supports === 'function'
        && CSS.supports('inset-block-start: anchor(--menu-button bottom)')
        && CSS.supports('inset-inline-end: anchor(--menu-button end)');

    const syncTrigger = (open) => {
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (icon) {
            icon.classList.toggle('fa-bars', !open);
            icon.classList.toggle('fa-xmark', open);
        }
    };

    const positionMenu = () => {
        if (supportsAnchor) {
            return;
        }
        const rect = button.getBoundingClientRect();
        const top = Math.round(rect.bottom);
        const right = Math.max(12, Math.round(document.documentElement.clientWidth - rect.right));
        menu.style.insetBlockStart = `${top}px`;
        menu.style.insetInlineEnd = `${right}px`;
    };

    if (supportsPopover) {
        menu.addEventListener('toggle', (event) => {
            const open = event.newState === 'open';
            if (open) {
                positionMenu();
            }
            syncTrigger(open);
        });

        window.addEventListener('resize', () => {
            if (menu.matches(':popover-open')) {
                positionMenu();
            }
        });
        return;
    }

    // Fallback progressif pour les navigateurs sans support natif de Popover.
    menu.removeAttribute('popover');
    menu.hidden = true;

    const setFallbackOpen = (open) => {
        if (open) {
            positionMenu();
        }
        menu.hidden = !open;
        menu.classList.toggle('is-open', open);
        syncTrigger(open);
    };

    button.addEventListener('click', (event) => {
        event.stopPropagation();
        setFallbackOpen(menu.hidden);
    });

    document.addEventListener('click', (event) => {
        if (!menu.hidden && !menu.contains(event.target) && !button.contains(event.target)) {
            setFallbackOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !menu.hidden) {
            setFallbackOpen(false);
            button.focus();
        }
    });
});
