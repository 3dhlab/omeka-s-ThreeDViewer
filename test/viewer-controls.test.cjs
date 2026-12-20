// Run with: node --test test/viewer-controls.test.cjs
'use strict';

const assert = require('node:assert/strict');
const { withStatus, createElement } = require('./Support/viewer-status.cjs');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { test } = require('node:test');
const { runInNewContext } = require('node:vm');

const source = readFileSync(join(__dirname, '../asset/js/viewer-controls.js'), 'utf8');

const ENTER = 'View 3D model fullscreen';
const EXIT = 'Exit fullscreen 3D model';
const FULLSCREEN_BUTTON = '.threedviewer-fullscreen button:not(.threedviewer-lighting-toggle)';

/** A listener registry with addEventListener and a way to fire an event at it */
function listening(target) {
    target.listeners = [];
    target.addEventListener = (type, listener, options) => {
        target.listeners.push({ type, listener, options });
    };
    target.fire = (type, event) => {
        target.listeners.filter((l) => l.type === type).forEach((l) => l.listener(event || { type }));
    };
    target.count = (type) => target.listeners.filter((l) => l.type === type).length;
    return target;
}

/**
 * The GLB viewer's fullscreen button, as GlbRenderer writes it: labelled to enter fullscreen,
 * carrying both labels.
 */
function makeButton() {
    const attributes = { 'aria-label': ENTER };
    return listening({
        hidden: false,
        title: ENTER,
        dataset: { enterLabel: ENTER, exitLabel: EXIT },
        setAttribute: (name, value) => { attributes[name] = String(value); },
        getAttribute: (name) => (name in attributes ? attributes[name] : null),
        click() {
            this.fire('click');
        }
    });
}

/**
 * A .threedviewer-model-stage. Only the fullscreen button's selector is known: the lighting
 * toggle sits beside it in the same control and must not be taken for it.
 *
 * @param {object} options button: false for none; fullscreen: 'ok', 'reject' or false (no API)
 */
function makeStage(options) {
    const opts = Object.assign({ button: true, fullscreen: 'ok' }, options || {});
    const button = opts.button ? makeButton() : null;
    const stage = {
        dataset: Object.assign({}, opts.dataset || {}),
        button,
        requests: 0,
        querySelector(selector) {
            if (selector === 'model-viewer') return opts.viewer;
            if (selector === '[data-viewer-status]') return opts.status;
            if (selector !== FULLSCREEN_BUTTON) {
                throw new Error('Unexpected selector: ' + selector);
            }
            return button;
        }
    };
    if (opts.fullscreen) {
        stage.requestFullscreen = function () {
            stage.requests++;
            return opts.fullscreen === 'reject' ? Promise.reject(new Error('denied')) : Promise.resolve();
        };
    }
    return stage;
}

function makeDocument(stages, readyState) {
    const document = listening({
        readyState: readyState || 'complete',
        fullscreenElement: null,
        exits: 0,
        exitFullscreen() {
            document.exits++;
            return Promise.resolve();
        },
        querySelectorAll(selector) {
            if (selector !== '.threedviewer-model-stage') {
                throw new Error('Unexpected selector: ' + selector);
            }
            return stages;
        }
    });
    return document;
}

function load(document) {
    runInNewContext(source, { document });
}

const label = (stage) => stage.button.getAttribute('aria-label');
const settle = () => new Promise((resolve) => setImmediate(resolve));

test('A loaded page: each stage is marked ready and its button labelled to enter fullscreen', () => {
    const stages = [makeStage(), makeStage()];
    const document = makeDocument(stages);
    load(document);
    stages.forEach((stage) => {
        assert.equal(stage.dataset.viewerControlsReady, 'true');
        assert.equal(label(stage), ENTER);
        assert.equal(stage.button.title, ENTER);
        assert.equal(stage.button.hidden, false);
        assert.equal(stage.button.count('click'), 1);
    });
});

test('A loading page: nothing is installed until DOMContentLoaded, then it is, once', () => {
    const stage = makeStage();
    const document = makeDocument([stage], 'loading');
    load(document);
    assert.equal(stage.dataset.viewerControlsReady, undefined);
    assert.equal(stage.button.count('click'), 0);
    assert.equal(document.count('DOMContentLoaded'), 1);
    document.fire('DOMContentLoaded');
    assert.equal(stage.dataset.viewerControlsReady, 'true');
    assert.equal(stage.button.count('click'), 1);
});

test('A loaded page does not wait for DOMContentLoaded', () => {
    const document = makeDocument([makeStage()]);
    load(document);
    assert.equal(document.count('DOMContentLoaded'), 0);
});

test('The button asks for fullscreen on its own stage', async () => {
    const stages = [makeStage(), makeStage()];
    const document = makeDocument(stages);
    load(document);
    stages[1].button.click();
    assert.equal(stages[1].requests, 1);
    assert.equal(stages[0].requests, 0);
    assert.equal(document.exits, 0);
    await settle();
    assert.equal(stages[1].button.hidden, false, 'granted: the button stays');
});

test('The button leaves fullscreen when its stage is the fullscreen one', () => {
    const stage = makeStage();
    const document = makeDocument([stage]);
    load(document);
    document.fullscreenElement = stage;
    stage.button.click();
    assert.equal(document.exits, 1);
    assert.equal(stage.requests, 0);
});

test('Another stage in fullscreen: the button asks for its own', () => {
    const stages = [makeStage(), makeStage()];
    const document = makeDocument(stages);
    load(document);
    document.fullscreenElement = stages[0];
    stages[1].button.click();
    assert.equal(stages[1].requests, 1);
    assert.equal(document.exits, 0);
});

test('Fullscreen refused: the button hides, since it cannot work', async () => {
    const stage = makeStage({ fullscreen: 'reject' });
    load(makeDocument([stage]));
    stage.button.click();
    await settle();
    assert.equal(stage.button.hidden, true);
});

test('No fullscreen API: the button is hidden and does nothing', () => {
    const stage = makeStage({ fullscreen: false });
    load(makeDocument([stage]));
    assert.equal(stage.button.hidden, true);
    assert.equal(stage.button.count('click'), 0);
});

test('A stage without a fullscreen button is left alone, and the others still work', () => {
    const bare = makeStage({ button: false });
    const stage = makeStage();
    const document = makeDocument([bare, stage]);
    assert.doesNotThrow(() => load(document));
    assert.equal(bare.dataset.viewerControlsReady, 'true');
    assert.equal(stage.button.count('click'), 1);
    document.fullscreenElement = stage;
    assert.doesNotThrow(() => document.fire('fullscreenchange'));
    assert.equal(label(stage), EXIT);
});

test('Entering and leaving fullscreen relabels each button for its own stage', () => {
    const stages = [makeStage(), makeStage()];
    const document = makeDocument(stages);
    load(document);
    assert.equal(document.count('fullscreenchange'), 1);
    document.fullscreenElement = stages[0];
    document.fire('fullscreenchange');
    assert.equal(label(stages[0]), EXIT);
    assert.equal(stages[0].button.title, EXIT);
    assert.equal(label(stages[1]), ENTER);
    assert.equal(stages[1].button.title, ENTER);
    document.fullscreenElement = null;
    document.fire('fullscreenchange');
    assert.equal(label(stages[0]), ENTER);
    assert.equal(stages[0].button.title, ENTER);
});

test('A stage already in fullscreen when the controls install is labelled to exit', () => {
    const stage = makeStage();
    const document = makeDocument([stage]);
    document.fullscreenElement = stage;
    load(document);
    assert.equal(label(stage), EXIT);
    assert.equal(stage.button.title, EXIT);
});

test('Installing again (the script loaded twice) adds no second click handler', () => {
    const stage = makeStage();
    const document = makeDocument([stage]);
    load(document);
    load(document);
    assert.equal(stage.button.count('click'), 1);
    stage.button.click();
    assert.equal(stage.requests, 1);
});

test('A stage already marked ready is skipped, though its label still follows the state', () => {
    const stage = makeStage({ dataset: { viewerControlsReady: 'true' }, fullscreen: false });
    const document = makeDocument([stage]);
    document.fullscreenElement = stage;
    load(document);
    assert.equal(stage.button.count('click'), 0);
    assert.equal(stage.button.hidden, false, 'not hidden by a second install');
    assert.equal(label(stage), EXIT);
});

function model(src = '/sample.glb', loaded = false) {
    const viewer = listening({ src, loaded, getAttribute: () => viewer.src });
    const status = { textContent: 'Loading', dataset: { errorLoad: 'Unknown', errorFetch: 'Unavailable',
        errorUnsupported: 'Unsupported', errorDecode: 'Invalid file', errorRender: 'Cannot display' } };
    withStatus(status);
    const stage = makeStage({ viewer, status, fullscreen: false });
    return { stage, viewer, status };
}

function installModels(models, library = true) {
    const document = makeDocument(models.map(m => m.stage));
    document.createElement = createElement;
    const timers = [];
    for (const { stage } of models) {
        stage.querySelector('model-viewer').matches = selector => selector === ':defined' && library;
    }
    let available = false;
    const window = {
        setTimeout: () => {},
        PerformanceObserver: class {
            constructor(callback) { this.callback = callback; }
            observe() { timers.push(() => { available = true; this.callback(); }); }
            disconnect() {}
        },
        performance: { getEntriesByName: url => available && url === '/missing.glb' ? [{ responseStatus: 404 }] : [] }
    };
    class MutationObserver {
        constructor(callback) { this.callback = callback; }
        observe(viewer) { viewer.change = this.callback; }
    }
    runInNewContext(source, { document, window, MutationObserver });
    return () => timers.splice(0).forEach(f => f());
}

test('the failing model alone gets a safe message, even without fullscreen support', () => {
    const good = model();
    const bad = model();
    installModels([good, bad]);
    good.viewer.fire('load');
    for (const [detail, expected] of [
        [{ type: 'webglcontextlost' }, 'Cannot display'],
        [{ sourceError: new SyntaxError('/private') }, 'Invalid file'],
        [{ sourceError: new Error('Unsupported extension SECRET') }, 'Unsupported'],
        [{ sourceError: new Error('Failed to fetch /private') }, 'Unavailable'],
        [{ sourceError: new Error('internal details') }, 'Unknown'],
        [undefined, 'Unknown']
    ]) {
        bad.viewer.fire('error', { detail });
        assert.equal(bad.status.firstElementChild.textContent, expected);
        assert.equal(bad.status.hidden, false);
        assert.equal(good.status.hidden, true);
    }
    bad.viewer.fire('load');
    assert.equal(bad.status.hidden, true);
});

test('a deferred source, a cached model and an empty URL have distinct states', () => {
    const deferred = model(null);
    const cached = model('/cached.glb', true);
    const empty = model('');
    installModels([deferred, cached, empty]);
    assert.equal(deferred.status.hidden, true);
    assert.equal(cached.status.hidden, true);
    cached.viewer.change();
    assert.equal(cached.status.hidden, true, 'a theme reassigning the same URL keeps the loaded model');
    assert.equal(empty.status.firstElementChild.textContent, 'Unavailable');
    deferred.viewer.src = '/next.glb';
    deferred.viewer.change();
    assert.equal(deferred.status.hidden, false);
    assert.equal(deferred.status.textContent, 'Loading');
});

test('a late HTTP status can refine a failure without interfering with a new source', () => {
    const { stage, viewer, status } = model('/missing.glb');
    const flush = installModels([{ stage }]);
    viewer.fire('error');
    assert.equal(status.firstElementChild.textContent, 'Unknown');
    flush();
    assert.equal(status.firstElementChild.textContent, 'Unavailable');

    const next = model('/missing.glb');
    const finish = installModels([next]);
    next.viewer.fire('error');
    next.viewer.src = '/new.glb';
    next.viewer.change();
    finish();
    assert.equal(next.status.textContent, 'Loading');
    assert.equal(next.status.dataset.viewerStatus, 'loading');
});

test('an unavailable model-viewer library leaves a visible error', () => {
    const missing = model();
    installModels([missing], false);
    assert.equal(missing.status.firstElementChild.textContent, 'Cannot display');
});
