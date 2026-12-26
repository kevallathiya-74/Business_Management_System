import { Html5Qrcode, Html5QrcodeScannerState, Html5QrcodeSupportedFormats } from 'html5-qrcode';

export const SCANNER_STATES = Object.freeze({
    IDLE: 'idle',
    REQUESTING_PERMISSION: 'requesting_permission',
    STARTING: 'starting',
    SCANNING: 'scanning',
    PROCESSING: 'processing',
    PAUSED: 'paused',
    STOPPING: 'stopping',
    ERROR: 'error',
});

export const SCANNER_MESSAGES = Object.freeze({
    READY: 'Ready to scan',
    OPENING: 'Opening camera',
    PRODUCT_ADDED: 'Product added',
    QUANTITY_UPDATED: 'Quantity updated',
    NOT_FOUND: 'Product not found',
    INVALID: 'Invalid barcode',
    PERMISSION_DENIED: 'Allow camera access to scan',
    POLICY_BLOCKED: 'Camera blocked by site security policy',
    UNAVAILABLE: 'Camera is unavailable',
    CONNECTION_LOST: 'Connection lost. Try again',
    PRODUCT_UNAVAILABLE: 'This product is unavailable',
});

const SUPPORTED_FORMATS = [
    Html5QrcodeSupportedFormats.CODE_128,
    Html5QrcodeSupportedFormats.EAN_13,
    Html5QrcodeSupportedFormats.EAN_8,
];

function isValidBarcode(code) {
    return (
        typeof code === 'string' &&
        code.length > 0 &&
        code.length <= 80 &&
        !/[\x00-\x1F\x7F]/.test(code)
    );
}

function isPermissionError(error) {
    const name = String(error?.name || '');
    const message = String(error?.message || error || '');
    return (
        /NotAllowedError|PermissionDeniedError/i.test(name) ||
        /permission|denied|not allowed/i.test(message)
    );
}

export function createBarcodeScanner({ elementId, onScan, onStateChange, dedupeMs = 1500 }) {
    let state = SCANNER_STATES.IDLE;
    let instance = null;
    let stopPromise = null;
    let stopRequested = false;
    let lastCode = '';
    let lastCodeAt = 0;
    let listenersAttached = false;

    function setState(nextState, message = null) {
        state = nextState;
        if (typeof onStateChange === 'function') {
            onStateChange(nextState, message);
        }
    }

    function handleVisibilityChange() {
        if (document.hidden && state !== SCANNER_STATES.IDLE && state !== SCANNER_STATES.STOPPING) {
            void stop();
        }
    }

    function handlePageHide() {
        if (state !== SCANNER_STATES.IDLE && state !== SCANNER_STATES.STOPPING) {
            void stop();
        }
    }

    function attachLifecycleListeners() {
        if (listenersAttached) {
            return;
        }
        document.addEventListener('visibilitychange', handleVisibilityChange);
        window.addEventListener('pagehide', handlePageHide);
        listenersAttached = true;
    }

    function detachLifecycleListeners() {
        if (!listenersAttached) {
            return;
        }
        document.removeEventListener('visibilitychange', handleVisibilityChange);
        window.removeEventListener('pagehide', handlePageHide);
        listenersAttached = false;
    }

    function safeClearInstance() {
        if (!instance) {
            return;
        }
        try {
            const sdkState = instance.getState();
            if (
                sdkState !== Html5QrcodeScannerState.SCANNING &&
                sdkState !== Html5QrcodeScannerState.PAUSED
            ) {
                instance.clear();
            }
        } catch {
            // Ignore cleanup errors if element is already detached
        }
    }

    async function handleDecodeSuccess(decodedText) {
        if (state !== SCANNER_STATES.SCANNING) {
            return;
        }

        const code = typeof decodedText === 'string' ? decodedText.trim() : '';
        const now = Date.now();

        if (!isValidBarcode(code)) {
            if (code !== lastCode || now - lastCodeAt >= dedupeMs) {
                lastCode = code;
                lastCodeAt = now;
                setState(SCANNER_STATES.SCANNING, SCANNER_MESSAGES.INVALID);
            }
            return;
        }

        if (code === lastCode && now - lastCodeAt < dedupeMs) {
            return;
        }

        lastCode = code;
        lastCodeAt = now;
        setState(SCANNER_STATES.PROCESSING);

        try {
            if (instance && instance.getState() === Html5QrcodeScannerState.SCANNING) {
                instance.pause(true);
            }
        } catch {
            // Continue processing even if pause is unsupported
        }

        try {
            if (typeof onScan === 'function') {
                await onScan(code);
            }
        } finally {
            if (state === SCANNER_STATES.PROCESSING && !stopRequested) {
                try {
                    if (instance && instance.getState() === Html5QrcodeScannerState.PAUSED) {
                        instance.resume();
                    }
                } catch {
                    // Ignore resume errors during teardown
                }
                setState(SCANNER_STATES.SCANNING);
            }
        }
    }

    async function start() {
        if (stopPromise) {
            await stopPromise;
        }

        if (
            state === SCANNER_STATES.REQUESTING_PERMISSION ||
            state === SCANNER_STATES.STARTING ||
            state === SCANNER_STATES.SCANNING ||
            state === SCANNER_STATES.PROCESSING
        ) {
            return false;
        }

        stopRequested = false;
        lastCode = '';
        lastCodeAt = 0;

        setState(SCANNER_STATES.REQUESTING_PERMISSION, SCANNER_MESSAGES.OPENING);

        if (
            document.permissionsPolicy?.allowsFeature?.('camera') === false ||
            document.featurePolicy?.allowsFeature?.('camera') === false
        ) {
            setState(SCANNER_STATES.ERROR, SCANNER_MESSAGES.POLICY_BLOCKED);
            return false;
        }

        if (
            window.isSecureContext === false ||
            typeof navigator === 'undefined' ||
            !navigator.mediaDevices ||
            typeof navigator.mediaDevices.getUserMedia !== 'function'
        ) {
            setState(SCANNER_STATES.ERROR, SCANNER_MESSAGES.UNAVAILABLE);
            return false;
        }

        try {
            if (!instance) {
                instance = new Html5Qrcode(elementId, {
                    formatsToSupport: SUPPORTED_FORMATS,
                    verbose: false,
                });
            }

            setState(SCANNER_STATES.STARTING, SCANNER_MESSAGES.OPENING);

            await instance.start(
                { facingMode: 'environment' },
                {
                    fps: 10,
                    qrbox: (viewfinderWidth, viewfinderHeight) => ({
                        width: Math.min(320, Math.max(180, Math.floor(viewfinderWidth * 0.82))),
                        height: Math.min(180, Math.max(110, Math.floor(viewfinderHeight * 0.45))),
                    }),
                    disableFlip: false,
                },
                handleDecodeSuccess,
                () => {}
            );

            if (stopRequested) {
                await stop();
                return false;
            }

            attachLifecycleListeners();
            setState(SCANNER_STATES.SCANNING, SCANNER_MESSAGES.READY);
            return true;
        } catch (error) {
            safeClearInstance();
            instance = null;
            setState(
                SCANNER_STATES.ERROR,
                isPermissionError(error)
                    ? SCANNER_MESSAGES.PERMISSION_DENIED
                    : SCANNER_MESSAGES.UNAVAILABLE
            );
            return false;
        }
    }

    function pause() {
        if (!instance || state !== SCANNER_STATES.SCANNING) {
            return;
        }
        if (instance.getState() === Html5QrcodeScannerState.SCANNING) {
            instance.pause(true);
            setState(SCANNER_STATES.PAUSED);
        }
    }

    function resume() {
        if (!instance || state !== SCANNER_STATES.PAUSED) {
            return;
        }
        if (instance.getState() === Html5QrcodeScannerState.PAUSED) {
            instance.resume();
            setState(SCANNER_STATES.SCANNING, SCANNER_MESSAGES.READY);
        }
    }

    function stop() {
        if (stopPromise) {
            return stopPromise;
        }

        if (state === SCANNER_STATES.IDLE && !instance) {
            detachLifecycleListeners();
            return Promise.resolve();
        }

        stopRequested = true;
        setState(SCANNER_STATES.STOPPING);

        stopPromise = (async () => {
            detachLifecycleListeners();

            if (instance) {
                try {
                    const sdkState = instance.getState();
                    if (
                        sdkState === Html5QrcodeScannerState.SCANNING ||
                        sdkState === Html5QrcodeScannerState.PAUSED
                    ) {
                        await instance.stop();
                    }
                } catch {
                    // Ignore stop errors if stream already ended
                }

                safeClearInstance();
                instance = null;
            }

            stopRequested = false;
            setState(SCANNER_STATES.IDLE);
        })().finally(() => {
            stopPromise = null;
        });

        return stopPromise;
    }

    async function destroy() {
        await stop();
        onScan = null;
        onStateChange = null;
    }

    return {
        getState: () => state,
        start,
        pause,
        resume,
        stop,
        destroy,
    };
}
