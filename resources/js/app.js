import './bootstrap';
import './validation-gu';
import './customer-form';
import './invoice-form';
import './purchase-form';
import './entity-selector';
import './karigar-job-source';
import './payment-form';
import './voice-input';
import './pwa';
import './qr-codes';
import './sweet-alerts';
import 'bootstrap';

const desktopBreakpoint = window.matchMedia('(min-width: 992px)');
const shell = document.getElementById('appShell');
const collapseButton = document.getElementById('sidebarCollapse');
const mobileButtons = document.querySelectorAll('[data-mobile-menu-trigger]');
const overlay = document.getElementById('sidebarOverlay');

const storage = {
    get(key) {
        try { return window.localStorage.getItem(key); } catch { return null; }
    },
    set(key, value) {
        try { window.localStorage.setItem(key, value); } catch { /* Layout works when storage is blocked. */ }
    },
};

function setDesktopCollapsed(collapsed) {
    if (!shell) return;
    shell.classList.toggle('sidebar-collapsed', collapsed);
    collapseButton?.setAttribute('aria-expanded', String(!collapsed));
    collapseButton?.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
    storage.set('bj-sidebar-collapsed', collapsed ? '1' : '0');
}

function setMobileOpen(open) {
    if (!shell) return;
    shell.classList.toggle('sidebar-mobile-open', open);
    document.body.classList.toggle('sidebar-open', open);
    mobileButtons.forEach((button) => button.setAttribute('aria-expanded', String(open)));
    if (overlay) overlay.hidden = !open;
}

if (shell) {
    setDesktopCollapsed(desktopBreakpoint.matches && storage.get('bj-sidebar-collapsed') === '1');
    setMobileOpen(false);
    collapseButton?.addEventListener('click', () => setDesktopCollapsed(!shell.classList.contains('sidebar-collapsed')));
    mobileButtons.forEach((button) => {
        button.addEventListener('click', () => setMobileOpen(!shell.classList.contains('sidebar-mobile-open')));
    });
    overlay?.addEventListener('click', () => setMobileOpen(false));
    document.querySelectorAll('#appSidebar a').forEach((link) => {
        link.addEventListener('click', () => {
            if (!desktopBreakpoint.matches) setMobileOpen(false);
        });
    });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') setMobileOpen(false); });
    desktopBreakpoint.addEventListener('change', (event) => {
        setMobileOpen(false);
        if (event.matches) setDesktopCollapsed(storage.get('bj-sidebar-collapsed') === '1');
    });
}

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.querySelector(button.dataset.passwordToggle);
        if (!input) return;
        const showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
    });
});
