export const PWA_INSTALL_STATES = Object.freeze({
    NOT_AVAILABLE: 'not_available',
    READY: 'ready',
    REQUESTED: 'requested',
    WAITING: 'waiting',
    INSTALLED: 'installed',
    ALREADY_INSTALLED: 'already_installed',
    DISMISSED: 'dismissed',
    UNAVAILABLE: 'unavailable',
    FAILED: 'failed',
});

export const PWA_UPDATE_STATES = Object.freeze({
    IDLE: 'idle',
    CHECKING: 'checking',
    INSTALLING: 'installing',
    WAITING: 'waiting',
    UPDATING: 'updating',
    ACTIVATING: 'activating',
    RELOADING: 'reloading',
    FAILED: 'failed',
});

export function detectInstalledPwa() {
    return (
        window.matchMedia('(display-mode: standalone)').matches ||
        window.matchMedia('(display-mode: window-controls-overlay)').matches ||
        window.navigator.standalone === true ||
        document.referrer.startsWith('android-app://')
    );
}

export function registerPwaStore(Alpine) {
    // Keep native browser objects outside Alpine's reactive Proxy.
    let deferredPrompt = null;
    let swRegistration = null;
    let waitingWorker = null;
    let updateTimeoutId = null;
    let statusTimeoutId = null;
    let reloadingNow = false;

    const compiledVersion = typeof __APP_VERSION__ !== 'undefined' ? __APP_VERSION__ : 'v1.0.0';

    Alpine.store('pwa', {
        online: navigator.onLine,
        justReconnected: false,
        canInstall: false,
        installing: false,
        isInstalled: false,
        isIos: false,
        showIosHelp: false,
        installState: PWA_INSTALL_STATES.NOT_AVAILABLE,
        installStatusText: '',
        runningVersion: compiledVersion,
        availableVersion: '',
        updateState: PWA_UPDATE_STATES.IDLE,
        updateAvailable: false,
        updating: false,
        updateError: '',

        init() {
            this.isInstalled = detectInstalledPwa();
            this.isIos = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;

            if (this.isInstalled) {
                this.installState = PWA_INSTALL_STATES.ALREADY_INSTALLED;
                this.installStatusText = 'Already installed';
            } else if (this.isIos) {
                this.installState = PWA_INSTALL_STATES.UNAVAILABLE;
                this.installStatusText = 'Add to Home Screen via Safari Share menu';
            }

            const standaloneMq = window.matchMedia('(display-mode: standalone)');
            if (typeof standaloneMq.addEventListener === 'function') {
                standaloneMq.addEventListener('change', (e) => {
                    if (e.matches) {
                        this.isInstalled = true;
                        this.canInstall = false;
                        this.installState = PWA_INSTALL_STATES.ALREADY_INSTALLED;
                        this.installStatusText = 'Already installed';
                    }
                });
            }

            this.checkRelatedApps();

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
                deferredPrompt = event;
                if (!this.isInstalled) {
                    this.canInstall = true;
                    this.installState = PWA_INSTALL_STATES.READY;
                    this.installStatusText = 'Ready to install';
                }
            });

            window.addEventListener('appinstalled', () => {
                deferredPrompt = null;
                this.installing = false;
                this.canInstall = false;
                this.isInstalled = true;
                this.showIosHelp = false;
                this.installState = PWA_INSTALL_STATES.INSTALLED;
                this.installStatusText = 'Installed';
                this.scheduleStatusClear();
            });

            this.registerServiceWorker();
        },

        async checkRelatedApps() {
            if (this.isInstalled || typeof navigator.getInstalledRelatedApps !== 'function') {
                return;
            }
            try {
                const apps = await navigator.getInstalledRelatedApps();
                if (Array.isArray(apps) && apps.length > 0) {
                    this.canInstall = false;
                    this.installState = PWA_INSTALL_STATES.ALREADY_INSTALLED;
                    this.installStatusText = 'Already installed';
                }
            } catch {
                // Ignore unsupported platforms
            }
        },

        scheduleStatusClear() {
            if (statusTimeoutId) {
                clearTimeout(statusTimeoutId);
            }
            statusTimeoutId = setTimeout(() => {
                if (
                    this.installState === PWA_INSTALL_STATES.DISMISSED ||
                    this.installState === PWA_INSTALL_STATES.FAILED ||
                    this.installState === PWA_INSTALL_STATES.INSTALLED
                ) {
                    this.installStatusText = '';
                }
            }, 5000);
        },

        async fetchAvailableVersion() {
            try {
                const res = await fetch('/build/version.json', { cache: 'no-store' });
                if (!res.ok) {
                    return;
                }
                const data = await res.json();
                if (data?.version && data.version !== this.runningVersion) {
                    this.availableVersion = data.version;
                }
            } catch {
                // Optional metadata; update still works without it
            }
        },

        triggerReloadOnce() {
            if (reloadingNow) {
                return;
            }
            reloadingNow = true;
            if (updateTimeoutId) {
                clearTimeout(updateTimeoutId);
                updateTimeoutId = null;
            }
            this.updateState = PWA_UPDATE_STATES.RELOADING;
            window.location.reload();
        },

        registerServiceWorker() {
            if (!window.isSecureContext || !('serviceWorker' in navigator) || import.meta.hot) {
                return;
            }

            navigator.serviceWorker.addEventListener('controllerchange', () => {
                if (
                    this.isInstalled &&
                    (this.updating || this.updateState === PWA_UPDATE_STATES.ACTIVATING)
                ) {
                    this.triggerReloadOnce();
                }
            });

            window.addEventListener('load', () => {
                navigator.serviceWorker
                    .register('/sw.js', { scope: '/', updateViaCache: 'none' })
                    .then((registration) => {
                        swRegistration = registration;

                        const markWaiting = (worker) => {
                            if (!worker) {
                                return;
                            }
                            waitingWorker = worker;
                            this.updateState = PWA_UPDATE_STATES.WAITING;
                            this.updateAvailable = true;
                            void this.fetchAvailableVersion();
                        };

                        if (registration.waiting) {
                            markWaiting(registration.waiting);
                        }

                        registration.addEventListener('updatefound', () => {
                            const newWorker = registration.installing;
                            if (!newWorker) {
                                return;
                            }

                            this.updateState = PWA_UPDATE_STATES.INSTALLING;

                            newWorker.addEventListener('statechange', () => {
                                if (
                                    newWorker.state === 'installed' &&
                                    navigator.serviceWorker.controller
                                ) {
                                    markWaiting(newWorker);
                                } else if (
                                    newWorker.state === 'redundant' &&
                                    this.updateState === PWA_UPDATE_STATES.INSTALLING
                                ) {
                                    this.updateState = PWA_UPDATE_STATES.IDLE;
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
            if (this.installing || !deferredPrompt) {
                if (!deferredPrompt && !this.isInstalled) {
                    this.installState = PWA_INSTALL_STATES.UNAVAILABLE;
                    this.installStatusText = 'Installation unavailable';
                    this.scheduleStatusClear();
                }
                return;
            }

            this.installing = true;
            this.installState = PWA_INSTALL_STATES.REQUESTED;
            this.installStatusText = 'Installation requested';

            try {
                const promptCall = deferredPrompt.prompt();
                this.installState = PWA_INSTALL_STATES.WAITING;
                this.installStatusText = 'Waiting for browser response';
                await promptCall;

                const choice = await deferredPrompt.userChoice;
                if (choice?.outcome === 'accepted') {
                    this.installState = PWA_INSTALL_STATES.INSTALLED;
                    this.installStatusText = 'Installed';
                    this.canInstall = false;
                } else {
                    this.installState = PWA_INSTALL_STATES.DISMISSED;
                    this.installStatusText = 'Installation dismissed';
                    this.canInstall = false;
                }
                this.scheduleStatusClear();
            } catch {
                this.installState = PWA_INSTALL_STATES.FAILED;
                this.installStatusText = 'Installation failed';
                this.scheduleStatusClear();
            } finally {
                deferredPrompt = null;
                this.installing = false;
            }
        },

        async applyUpdate() {
            if (!this.isInstalled || this.updating) {
                return;
            }

            this.updating = true;
            this.updateError = '';
            this.updateState = PWA_UPDATE_STATES.UPDATING;

            try {
                const reg = swRegistration || (await navigator.serviceWorker.getRegistration());
                const worker = waitingWorker || reg?.waiting || null;

                if (!worker) {
                    this.updating = false;
                    this.updateState = PWA_UPDATE_STATES.FAILED;
                    this.updateError = 'No waiting update found. Please reload.';
                    return;
                }

                if (worker.state === 'activated') {
                    this.triggerReloadOnce();
                    return;
                }

                if (updateTimeoutId) {
                    clearTimeout(updateTimeoutId);
                }
                updateTimeoutId = setTimeout(() => {
                    this.updating = false;
                    this.updateState = PWA_UPDATE_STATES.FAILED;
                    this.updateError = 'Update did not activate in time. Please reload.';
                }, 8000);

                worker.addEventListener('statechange', () => {
                    if (worker.state === 'activating') {
                        this.updateState = PWA_UPDATE_STATES.ACTIVATING;
                    } else if (worker.state === 'activated') {
                        this.triggerReloadOnce();
                    } else if (worker.state === 'redundant') {
                        clearTimeout(updateTimeoutId);
                        this.updating = false;
                        this.updateState = PWA_UPDATE_STATES.FAILED;
                        this.updateError = 'Update failed. Please reload.';
                    }
                });

                worker.postMessage({ type: 'SKIP_WAITING' });
            } catch {
                if (updateTimeoutId) {
                    clearTimeout(updateTimeoutId);
                }
                this.updating = false;
                this.updateState = PWA_UPDATE_STATES.FAILED;
                this.updateError = 'Update could not complete. Please reload.';
            }
        },
    });
}
