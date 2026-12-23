/* Per-viewer loading feedback and fullscreen control for GLB and glTF media. */
(function () {
    'use strict';

    // The bundled model-viewer's global decoder setting gates *every* model on decoder
    // startup. Use the shared GLTFLoader's plugin hook to wait only on required meshes.
    let decoderUnavailable = false;

    function meshoptPlugin(parser) {
        return {
            name: 'ThreeDViewerMeshopt',
            async beforeRoot() {
                const required = parser.json.extensionsRequired;
                if (!Array.isArray(required) || !required.includes('EXT_meshopt_compression')
                    || parser.options.meshoptDecoder?.supported) {
                    return;
                }
                try {
                    // Module evaluation and its ready promise are shared across viewers.
                    const { MeshoptDecoder } = await import('../vendor/meshoptimizer/meshopt_decoder.js');
                    if (!MeshoptDecoder.supported) {
                        throw new Error('Meshopt requires WebAssembly');
                    }
                    await MeshoptDecoder.ready;
                    parser.options.meshoptDecoder = MeshoptDecoder;
                } catch (error) {
                    decoderUnavailable = true;
                    throw error;
                }
            }
        };
    }

    // As in model-viewer-lighting.js, keep access to private renderer symbols guarded.
    function symbolValue(object, name) {
        for (let current = object; current; current = Object.getPrototypeOf(current)) {
            const key = Object.getOwnPropertySymbols(current).find(symbol => symbol.description === name);
            if (key) {
                return object[key];
            }
        }
    }

    function configureMeshopt(viewer) {
        try {
            const cache = symbolValue(viewer, 'renderer')?.loader;
            const loader = symbolValue(cache, 'loader');
            // GLTFLoader.register deduplicates callbacks by identity.
            loader.register(meshoptPlugin);
        } catch {
            // A different model-viewer build may lack this hook. Leave its loader intact.
            decoderUnavailable = true;
        }
    }

    function failureKey(detail) {
        if (detail?.type === 'webglcontextlost') {
            return 'errorRender';
        }
        const error = detail?.sourceError;
        const message = error?.message || '';
        if (error?.response?.status >= 400 || /failed to (fetch|load buffer)/i.test(message)) {
            return 'errorFetch';
        }
        if (/unsupported (extension|format)|setMeshoptDecoder|no DRACOLoader/i.test(message)) {
            return 'errorUnsupported';
        }
        if (error?.name === 'SyntaxError' || error?.name === 'RangeError') {
            return 'errorDecode';
        }
        // Several failures, including missing dependencies, can look identical.
        return 'errorLoad';
    }

    // Keep the GLB usable while checking an optional companion. Do not enable AR
    // without ios-src: model-viewer would otherwise generate its own USDZ.
    async function enableQuickLook(viewer, signal) {
        if (!window.isSecureContext || !document.createElement('a').relList?.supports?.('ar')) {
            return;
        }
        try {
            const url = new URL(viewer.dataset.quickLook, window.location.href);
            if (url.origin !== window.location.origin || url.protocol !== 'https:' || url.username || url.password) {
                return;
            }
            // Recheck the public response even if a signed-in browser cached the original.
            const response = await fetch(url, {
                method: 'HEAD', mode: 'same-origin', credentials: 'omit', redirect: 'error', cache: 'no-store', signal
            });
            const type = response.headers.get('content-type')?.split(';')[0].trim().toLowerCase();
            if (signal.aborted || response.status !== 200 || type !== 'model/vnd.usdz+zip'
                || response.headers.get('content-length') === '0') {
                return;
            }
            viewer.setAttribute('ios-src', url.href);
            viewer.setAttribute('ar', '');
        } catch {
            // Offline, denied, missing or redirected. The preview needs no AR service.
        }
    }

    function watchModel(stage) {
        const viewer = stage.querySelector('model-viewer');
        const status = stage.querySelector('[data-viewer-status]');
        if (!viewer || !status) {
            return;
        }
        if (window.customElements) {
            window.customElements.whenDefined('model-viewer').then(() => configureMeshopt(viewer));
        }
        const loading = status.textContent;
        let source = viewer.getAttribute('src');
        let failure;
        let quickLook;
        function disableQuickLook() {
            if (quickLook) {
                quickLook.abort();
                quickLook = null;
                viewer.removeAttribute('ar');
                viewer.removeAttribute('ios-src');
            }
        }
        function loaded() {
            status.hidden = true;
            if (viewer.dataset?.quickLook && source && source === viewer.dataset.quickLookSource && !quickLook) {
                quickLook = new AbortController();
                enableQuickLook(viewer, quickLook.signal);
            }
        }
        function fail(key) {
            disableQuickLook();
            failure = key;
            status.dataset.viewerStatus = 'error';
            const title = document.createElement('strong');
            title.textContent = status.dataset[key];
            // model-viewer can discard the cause. Keep guidance conditional, and let a
            // confirmed HTTP error take precedence even if it arrives later.
            const help = key === 'errorLoad' && decoderUnavailable && status.dataset.meshoptHelp
                ? status.dataset.meshoptHelp : status.dataset[key + 'Help'];
            status.replaceChildren(title, ' ' + help);
            status.hidden = false;
        }
        function start() {
            // Themes can defer assigning src while a poster is displayed.
            disableQuickLook();
            failure = null;
            status.hidden = source === null;
            status.dataset.viewerStatus = 'loading';
            status.textContent = loading;
            if (!status.hidden && !source.trim()) {
                fail('errorFetch');
            }
        }
        viewer.addEventListener('load', loaded);
        viewer.addEventListener('error', function (event) {
            const key = failureKey(event.detail);
            fail(key);
            if (key === 'errorLoad' && source) {
                checkResponse(source);
            }
        });

        // model-viewer can report a generic failure before the browser records the HTTP status.
        // Inspect only this URL, without sending another request or disclosing the response.
        function checkResponse(failedSource) {
            if (!window.performance?.getEntriesByName) {
                return;
            }
            const url = document.createElement('a');
            url.href = failedSource;
            function check() {
                if (source !== failedSource || status.hidden || failure !== 'errorLoad') {
                    return true;
                }
                const entry = window.performance.getEntriesByName(url.href, 'resource').at(-1);
                if (entry?.responseStatus >= 400) {
                    fail('errorFetch');
                }
                return !!entry;
            }
            if (!check() && window.PerformanceObserver) {
                const observer = new window.PerformanceObserver(function () {
                    if (check()) {
                        observer.disconnect();
                    }
                });
                observer.observe({ entryTypes: ['resource'] });
                window.setTimeout(() => observer.disconnect(), 5000);
            }
        }

        new MutationObserver(function () {
            const next = viewer.getAttribute('src');
            if (source !== next) {
                source = next;
                start();
            }
        }).observe(viewer, { attributes: true, attributeFilter: ['src'] });
        if (viewer.loaded) {
            loaded();
        } else {
            start();
        }
        function checkLibrary() {
            // A registered element can still fail during construction, e.g. without WebGL.
            if (!viewer.matches(':defined')) {
                fail('errorRender');
            }
        }
        if (document.readyState === 'complete') {
            checkLibrary();
        } else {
            window.addEventListener('load', checkLibrary, { once: true });
        }
    }

    function install() {
        document.querySelectorAll('.threedviewer-model-stage').forEach(function (stage) {
            if (stage.dataset.viewerControlsReady === 'true') {
                return;
            }
            stage.dataset.viewerControlsReady = 'true';
            watchModel(stage);
            const button = stage.querySelector('.threedviewer-fullscreen button:not(.threedviewer-lighting-toggle)');
            if (!button || typeof stage.requestFullscreen !== 'function') {
                if (button) {
                    button.hidden = true;
                }
                return;
            }

            button.addEventListener('click', function () {
                if (document.fullscreenElement === stage) {
                    document.exitFullscreen();
                } else {
                    stage.requestFullscreen().catch(function () {
                        button.hidden = true;
                    });
                }
            });
        });
        updateButtons();
    }

    function updateButtons() {
        document.querySelectorAll('.threedviewer-model-stage').forEach(function (stage) {
            const button = stage.querySelector('.threedviewer-fullscreen button:not(.threedviewer-lighting-toggle)');
            if (!button) {
                return;
            }
            // The button holds both icons; the stylesheet shows the one for the stage's state
            const expanded = document.fullscreenElement === stage;
            const label = expanded ? button.dataset.exitLabel : button.dataset.enterLabel;
            button.setAttribute('aria-label', label);
            button.title = label;
        });
    }

    document.addEventListener('fullscreenchange', updateButtons);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', install, { once: true });
    } else {
        install();
    }
}());
