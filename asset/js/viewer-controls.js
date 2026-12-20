/* Per-viewer loading feedback and fullscreen control for GLB and glTF media. */
(function () {
    'use strict';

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

    function watchModel(stage) {
        const viewer = stage.querySelector('model-viewer');
        const status = stage.querySelector('[data-viewer-status]');
        if (!viewer || !status) {
            return;
        }
        const loading = status.textContent;
        let source = viewer.getAttribute('src');
        let failure;
        function fail(key) {
            failure = key;
            status.dataset.viewerStatus = 'error';
            const title = document.createElement('strong');
            title.textContent = status.dataset[key];
            status.replaceChildren(title, ' ' + status.dataset[key + 'Help']);
            status.hidden = false;
        }
        function start() {
            // Themes can defer assigning src while a poster is displayed.
            failure = null;
            status.hidden = source === null;
            status.dataset.viewerStatus = 'loading';
            status.textContent = loading;
            if (!status.hidden && !source.trim()) {
                fail('errorFetch');
            }
        }
        viewer.addEventListener('load', function () {
            status.hidden = true;
        });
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
            status.hidden = true;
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
