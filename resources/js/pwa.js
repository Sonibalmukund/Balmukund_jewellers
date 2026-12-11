import { Modal } from 'bootstrap';

const isLocalHost = ['localhost', '127.0.0.1'].includes(window.location.hostname);
const canUseServiceWorker = 'serviceWorker' in navigator && (window.isSecureContext || isLocalHost);

if (canUseServiceWorker) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js')
        .then((registration) => registration.update())
        .catch(() => {
            // The website remains usable if installation support is unavailable.
        }));
}

const userAgent = navigator.userAgent || '';
const isIOS = /iPad|iPhone|iPod/.test(userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
const isAndroid = /Android/i.test(userAgent);
const isMobile = isIOS || isAndroid || window.matchMedia('(max-width: 767px)').matches;
const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
const installButtons = document.querySelectorAll('[data-install-app]');
const modalElement = document.getElementById('installAppModal');
const installModal = modalElement ? Modal.getOrCreateInstance(modalElement) : null;
let installPrompt = null;

const setInstallButtonsVisible = (visible) => {
    installButtons.forEach((button) => button.classList.toggle('d-none', !visible));
};

if (modalElement) {
    const androidInstructions = modalElement.querySelector('[data-install-android]');
    const iosInstructions = modalElement.querySelector('[data-install-ios]');
    androidInstructions?.classList.toggle('d-none', isIOS);
    iosInstructions?.classList.toggle('d-none', isAndroid);
    modalElement.querySelector('[data-install-secure-warning]')?.classList.toggle('d-none', window.isSecureContext || isLocalHost);
    modalElement.querySelector('[data-copy-app-link]')?.addEventListener('click', async (event) => {
        const button = event.currentTarget;
        try {
            await navigator.clipboard.writeText(window.location.origin);
            button.textContent = 'Link copied';
            window.setTimeout(() => { button.textContent = 'Copy website link'; }, 1800);
        } catch {
            window.prompt('Copy this website link to your phone:', window.location.origin);
        }
    });
}

setInstallButtonsVisible(!isStandalone && isMobile);

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installPrompt = event;
    if (!isStandalone) setInstallButtonsVisible(true);
});

installButtons.forEach((button) => button.addEventListener('click', async () => {
    if (installPrompt) {
        await installPrompt.prompt();
        await installPrompt.userChoice;
        installPrompt = null;
        return;
    }
    installModal?.show();
}));

window.addEventListener('appinstalled', () => {
    installPrompt = null;
    setInstallButtonsVisible(false);
    installModal?.hide();
});
