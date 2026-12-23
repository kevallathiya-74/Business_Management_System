import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

document.addEventListener('alpine:init', () => {
    Alpine.store('pwa', {
        online: navigator.onLine,
        justReconnected: false,
        canInstall: false,
        isInstalled: false,
        isIos: false,
        showIosHelp: false,
        updateAvailable: false,
        deferredPrompt: null,
        waitingWorker: null,

        init() {
            this.isInstalled =
                window.matchMedia('(display-mode: standalone)').matches ||
                window.navigator.standalone === true;

            this.isIos =
                /iPad|iPhone|iPod/.test(navigator.userAgent) &&
                !window.MSStream;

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
                    .register('/sw.js', { scope: '/' })
                    .then((registration) => {
                        if (registration.waiting) {
                            this.waitingWorker = registration.waiting;
                            this.updateAvailable = true;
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
                                    this.waitingWorker = newWorker;
                                    this.updateAvailable = true;
                                }
                            });
                        });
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
            if (this.waitingWorker) {
                this.waitingWorker.postMessage({ type: 'SKIP_WAITING' });
            }
        },
    });
});

Alpine.start();
