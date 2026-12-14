import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

const source = readFileSync(new URL('../public/js/winter-snowfall.js', import.meta.url), 'utf8');

function events(target) {
    const listeners = new Map();
    return Object.assign(target, {
        addEventListener(name, listener) {
            if (!listeners.has(name)) listeners.set(name, new Set());
            listeners.get(name).add(listener);
        },
        dispatch(name) {
            for (const listener of listeners.get(name) ?? []) listener();
        },
    });
}

function browser({ intensity = 'medium', width = 1400, height = 900, dpr = 2,
    coarse = false, hidden = false, reduced = false, noCanvas = false } = {}) {
    let nextFrameId = 0;
    let contextRequests = 0;
    let canvasResizes = 0;
    let atlases = 0;
    let canvasWidth = 1;
    let canvasHeight = 1;
    const pending = new Map();
    const rendered = [];
    const canvas = {
        dataset: { snowIntensity: intensity },
        get width() { return canvasWidth; },
        get height() { return canvasHeight; },
        set width(value) { canvasWidth = value; canvasResizes += 1; },
        set height(value) { canvasHeight = value; canvasResizes += 1; },
        getContext() {
            contextRequests += 1;
            return {
                setTransform() {},
                clearRect() { rendered.push([]); },
                drawImage(...args) { rendered.at(-1).push(args); },
            };
        },
    };
    const motion = events({ matches: reduced });
    const document = events({
        hidden,
        getElementById: id => id === 'omcSnowfall' && !noCanvas ? canvas : null,
        createElement(tag) {
            assert.equal(tag, 'canvas');
            atlases += 1;
            return {
                getContext: () => ({
                    beginPath() {}, moveTo() {}, lineTo() {}, arc() {}, fill() {}, stroke() {},
                    save() {}, rect() {}, clip() {}, restore() {},
                }),
            };
        },
    });
    const window = events({
        innerWidth: width,
        innerHeight: height,
        devicePixelRatio: dpr,
        matchMedia: query => query.includes('reduced-motion') ? motion : { matches: coarse },
        requestAnimationFrame(callback) {
            pending.set(++nextFrameId, callback);
            return nextFrameId;
        },
        cancelAnimationFrame(id) { pending.delete(id); },
    });
    const math = Object.create(Math);
    math.random = () => .5;
    runInNewContext(source, { document, window, Math: math });

    return {
        canvas,
        window,
        rendered,
        get pendingFrames() { return pending.size; },
        get contextRequests() { return contextRequests; },
        get canvasResizes() { return canvasResizes; },
        get atlases() { return atlases; },
        tick(timestamp) {
            const callbacks = [...pending.values()];
            pending.clear();
            for (const callback of callbacks) callback(timestamp);
        },
        setHidden(value) {
            document.hidden = value;
            document.dispatch('visibilitychange');
        },
        setReducedMotion(value) {
            motion.matches = value;
            motion.dispatch('change');
        },
    };
}

test('each preset bounds the particle count, including unknown values', () => {
    for (const [intensity, mobile, desktop] of [
        ['light', 18, 35], ['medium', 32, 65], ['heavy', 48, 95], ['constructor', 32, 65],
    ]) {
        const phone = browser({ intensity, width: 390 });
        const laptop = browser({ intensity });
        phone.tick(0);
        laptop.tick(0);
        assert.equal(phone.rendered[0].length, mobile);
        assert.equal(laptop.rendered[0].length, desktop);
        assert.equal(phone.atlases, 1);
        assert.equal(laptop.atlases, 1);
    }
});

test('a large screen and a wide touch device stay within backing canvas and frame budgets', () => {
    const desktop = browser({ intensity: 'heavy', width: 4096, height: 2160, dpr: 4 });
    const tablet = browser({ intensity: 'heavy', width: 1366, height: 1024, dpr: 3, coarse: true });
    for (let frame = 0; frame < 120; frame += 1) {
        desktop.tick(frame * 1000 / 120);
        tablet.tick(frame * 1000 / 120);
    }

    assert.ok(desktop.canvas.width * desktop.canvas.height <= 1_800_000);
    assert.ok(tablet.canvas.width * tablet.canvas.height <= 600_000);
    assert.equal(tablet.rendered[0].length, 48);
    assert.equal(desktop.rendered[0].length, 95);
    assert.equal(desktop.rendered.length, 30);
    assert.equal(tablet.rendered.length, 24);
    assert.equal(desktop.atlases, 1);
    assert.equal(tablet.atlases, 1);

    const desktopNormal = browser({ width: 1000, height: 600, dpr: 3 });
    const phoneNormal = browser({ width: 390, height: 844, dpr: 3 });
    desktopNormal.tick(0);
    phoneNormal.tick(0);
    assert.equal(desktopNormal.canvas.width, 1250);
    assert.equal(phoneNormal.canvas.width, 390);
});

test('background, reduced motion and pagehide stop frames; pageshow restarts one loop', () => {
    const page = browser({ hidden: true, reduced: true });
    assert.equal(page.pendingFrames, 0);
    assert.equal(page.contextRequests, 0);
    page.setHidden(false);
    assert.equal(page.pendingFrames, 0);
    page.setReducedMotion(false);
    assert.equal(page.pendingFrames, 1);
    page.tick(0);
    page.tick(40);
    const beforeHide = page.rendered.at(-1)[0].slice(5, 7);

    page.setHidden(true);
    assert.equal(page.pendingFrames, 0);
    page.tick(5000);
    assert.equal(page.rendered.length, 2);
    page.setHidden(false);
    page.window.dispatch('pageshow');
    assert.equal(page.pendingFrames, 1);
    page.tick(5001);
    assert.deepEqual(page.rendered.at(-1)[0].slice(5, 7), beforeHide);

    page.setReducedMotion(true);
    assert.equal(page.pendingFrames, 0);
    page.setReducedMotion(false);
    assert.equal(page.pendingFrames, 1);
    page.window.dispatch('pagehide');
    page.setHidden(false);
    assert.equal(page.pendingFrames, 0);
    page.window.dispatch('pageshow');
    page.window.dispatch('pageshow');
    assert.equal(page.pendingFrames, 1);
    assert.equal(page.atlases, 1);
});

test('viewport changes are coalesced and unchanged dimensions do not reallocate canvas', () => {
    const page = browser({ intensity: 'heavy' });
    page.tick(0);
    const initialResizes = page.canvasResizes;
    page.window.dispatch('resize');
    page.window.dispatch('resize');
    page.tick(40);
    assert.equal(page.canvasResizes, initialResizes);

    for (const width of [900, 800, 390]) {
        page.window.innerWidth = width;
        page.window.dispatch('resize');
    }
    assert.equal(page.canvasResizes, initialResizes);
    page.tick(80);
    assert.equal(page.canvasResizes, initialResizes + 2);
    assert.equal(page.rendered.at(-1).length, 48);
    assert.equal(page.atlases, 1);
});

test('initialization is a no-op without the decorative canvas', () => {
    const page = browser({ noCanvas: true });
    assert.equal(page.contextRequests, 0);
    assert.equal(page.pendingFrames, 0);
    assert.equal(page.atlases, 0);
});
