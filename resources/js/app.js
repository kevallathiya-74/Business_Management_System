import './bootstrap';
import Alpine from 'alpinejs';
import { createBarcodeScanner, SCANNER_MESSAGES, SCANNER_STATES } from './barcode-scanner';

window.Alpine = Alpine;
window.createBarcodeScanner = createBarcodeScanner;
window.BARCODE_SCANNER_MESSAGES = SCANNER_MESSAGES;
window.BARCODE_SCANNER_STATES = SCANNER_STATES;

document.addEventListener('alpine:init', () => {
    Alpine.store('pwa', {
        online: navigator.onLine,
        justReconnected: false,
        canInstall: false,
        isInstalled: false,
        isIos: false,
        showIosHelp: false,
        updateAvailable: false,
        updating: false,
        updateError: '',
        updateTimer: null,
        deferredPrompt: null,
        waitingWorker: null,

        init() {
            this.isInstalled =
                window.matchMedia('(display-mode: standalone)').matches ||
                window.navigator.standalone === true;

            this.isIos = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;

            window.addEventListener('online', () => {
                this.online = true;
                this.justReconnected = true;
                setTimeout(() => {
                    this.justReconnected = false;
                }, 4000);
            });

            window.addEventListener('offline', () => {
                this.online = false;
                this.justReconnected = false;
            });

            window.addEventListener('beforeinstallprompt', (event) => {
                event.preventDefault();
                this.deferredPrompt = event;
                if (!this.isInstalled) {
                    this.canInstall = true;
                }
            });

            window.addEventListener('appinstalled', () => {
                this.deferredPrompt = null;
                this.canInstall = false;
                this.isInstalled = true;
                this.showIosHelp = false;
            });

            this.registerServiceWorker();
        },

        registerServiceWorker() {
            if (!window.isSecureContext || !('serviceWorker' in navigator) || import.meta.hot) {
                return;
            }

            let refreshing = false;
            navigator.serviceWorker.addEventListener('controllerchange', () => {
                if (refreshing) {
                    return;
                }
                refreshing = true;
                window.location.reload();
            });

            window.addEventListener('load', () => {
                navigator.serviceWorker
                    .register('/sw.js', { scope: '/', updateViaCache: 'none' })
                    .then((registration) => {
                        const notifyWaiting = (worker) => {
                            if (worker) {
                                this.waitingWorker = worker;
                                this.updateAvailable = true;
                            }
                        };

                        if (registration.waiting) {
                            notifyWaiting(registration.waiting);
                        }

                        registration.addEventListener('updatefound', () => {
                            const newWorker = registration.installing;
                            if (!newWorker) {
                                return;
                            }

                            newWorker.addEventListener('statechange', () => {
                                if (
                                    newWorker.state === 'installed' &&
                                    navigator.serviceWorker.controller
                                ) {
                                    notifyWaiting(newWorker);
                                }
                            });
                        });

                        let lastCheck = Date.now();
                        const checkForUpdate = () => {
                            const now = Date.now();
                            if (now - lastCheck < 30000) {
                                return;
                            }
                            lastCheck = now;
                            registration.update().catch(() => {});
                        };

                        document.addEventListener('visibilitychange', () => {
                            if (document.visibilityState === 'visible') {
                                checkForUpdate();
                            }
                        });

                        window.addEventListener('online', checkForUpdate);
                    })
                    .catch((error) => {
                        console.warn('Service worker registration failed:', error);
                    });
            });
        },

        async install() {
            if (!this.deferredPrompt) {
                return;
            }

            this.deferredPrompt.prompt();
            await this.deferredPrompt.userChoice;
            this.deferredPrompt = null;
            this.canInstall = false;
        },

        applyUpdate() {
            if (this.updating) {
                return;
            }
            if (!this.waitingWorker) {
                this.updateError = 'Update is not ready. Reload the page.';
                return;
            }

            this.updating = true;
            this.updateError = '';

            if (this.updateTimer) {
                clearTimeout(this.updateTimer);
            }
            this.updateTimer = setTimeout(() => {
                this.updating = false;
                this.updateError = 'Update timed out. Please reload the page.';
            }, 8000);

            try {
                this.waitingWorker.postMessage({ type: 'SKIP_WAITING' });
            } catch (_) {
                clearTimeout(this.updateTimer);
                this.updating = false;
                this.updateError = 'Update could not complete. Please reload the page.';
            }
        },
    });
});

function inferLoadingLabel(button) {
    if (button.dataset.loadingText) {
        return button.dataset.loadingText;
    }

    const text = (button.innerText || button.value || '').trim().toLowerCase();
    if (text.includes('sign in')) {
        return 'Signing in...';
    }
    if (text.includes('sign out')) {
        return 'Signing out...';
    }
    if (text.includes('delete')) {
        return 'Deleting...';
    }
    if (text.includes('print') || text.includes('label')) {
        return 'Preparing labels...';
    }
    if (
        text.includes('export') ||
        text.includes('pdf') ||
        text.includes('csv') ||
        text.includes('xlsx')
    ) {
        return 'Preparing export...';
    }
    if (text.includes('confirm')) {
        return 'Confirming...';
    }
    if (text.includes('update')) {
        return 'Updating...';
    }
    if (text.includes('save')) {
        return 'Saving...';
    }
    if (text.includes('create')) {
        return 'Creating...';
    }
    if (text.includes('apply') || text.includes('filter')) {
        return 'Loading...';
    }
    return 'Processing...';
}

function resetFormSubmitState(form) {
    delete form.dataset.submitting;
    form.removeAttribute('aria-busy');

    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
        btn.disabled = false;
        btn.removeAttribute('aria-busy');
        if (btn.dataset.originalHtml !== undefined) {
            btn.innerHTML = btn.dataset.originalHtml;
            delete btn.dataset.originalHtml;
        }
        if (btn.dataset.originalValue !== undefined) {
            btn.value = btn.dataset.originalValue;
            delete btn.dataset.originalValue;
        }
    });
}

function initFormSubmitProtection() {
    if (window.__bmsFormSubmitGuardInit) {
        return;
    }
    window.__bmsFormSubmitGuardInit = true;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        if (form.hasAttribute('data-no-loading') || form.target === '_blank') {
            return;
        }

        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
            return;
        }

        form.dataset.submitting = 'true';
        form.setAttribute('aria-busy', 'true');

        const submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
        const activeBtn =
            event.submitter instanceof HTMLElement ? event.submitter : submitButtons[0] || null;

        submitButtons.forEach((btn) => {
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
        });

        if (activeBtn) {
            const label = inferLoadingLabel(activeBtn);
            if (activeBtn.tagName === 'BUTTON') {
                if (activeBtn.dataset.originalHtml === undefined) {
                    activeBtn.dataset.originalHtml = activeBtn.innerHTML;
                }
                const span = document.createElement('span');
                span.textContent = label;
                const spinner = document.createElement('span');
                spinner.className = 'bms-spinner';
                spinner.setAttribute('aria-hidden', 'true');
                activeBtn.replaceChildren(spinner, span);
            } else if (activeBtn.tagName === 'INPUT') {
                if (activeBtn.dataset.originalValue === undefined) {
                    activeBtn.dataset.originalValue = activeBtn.value;
                }
                activeBtn.value = label;
            }
        }
    });

    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-submitting="true"]').forEach(resetFormSubmitState);
    });

    document.addEventListener('click', (event) => {
        const link =
            event.target instanceof Element
                ? event.target.closest('a[data-loading-link], a[href*="/pdf"], a[href*="/export"]')
                : null;
        if (!link || link.dataset.loading === 'true' || link.target === '_blank') {
            return;
        }
        link.dataset.loading = 'true';
        link.setAttribute('aria-busy', 'true');
        const originalHtml = link.innerHTML;
        const spinner = document.createElement('span');
        spinner.className = 'bms-spinner';
        spinner.setAttribute('aria-hidden', 'true');
        const span = document.createElement('span');
        span.textContent = link.dataset.loadingText || 'Preparing export...';
        link.replaceChildren(spinner, span);
        setTimeout(() => {
            if (document.body.contains(link)) {
                link.innerHTML = originalHtml;
                delete link.dataset.loading;
                link.removeAttribute('aria-busy');
            }
        }, 3000);
    });
}

initFormSubmitProtection();

Alpine.start();
