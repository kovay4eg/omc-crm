import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

const source = readFileSync(new URL('../public/js/scroll-headings.js', import.meta.url), 'utf8');

function eventTarget(target = {}) {
    const listeners = new Map();
    return Object.assign(target, {
        addEventListener(name, listener) {
            if (!listeners.has(name)) listeners.set(name, []);
            listeners.get(name).push(listener);
        },
        emit(name) {
            for (const listener of listeners.get(name) ?? []) listener();
        },
    });
}

function fixture(blocks, { width = 400, height = 800, observers = true } = {}) {
    const frames = new Map();
    const operations = [];
    let frameId = 0;
    let intersections;
    const headings = blocks.map(({ id, top, left = 0, regionWidth = width, inset = 0, regionHeight = 120 }) => {
        const state = { top, left, regionWidth, regionHeight, inset, offset: 0 };
        const region = {
            getBoundingClientRect() {
                operations.push(`region:${id}`);
                return {
                    left: state.left,
                    width: state.regionWidth,
                    height: state.regionHeight,
                    top: state.top,
                    bottom: state.top + state.regionHeight,
                };
            },
        };
        const element = {
            closest: () => region,
            getBoundingClientRect() {
                operations.push(`text:${id}`);
                return { top: state.top + state.inset };
            },
            style: {
                setProperty(property, pixels) {
                    assert.equal(property, '--scroll-heading-x');
                    operations.push(`write:${id}`);
                    state.offset = Number.parseFloat(pixels);
                },
            },
        };
        return { state, region, element };
    });
    const document = eventTarget({
        hidden: false,
        documentElement: { clientWidth: width, clientHeight: height },
        querySelectorAll: selector => {
            assert.equal(selector, '[data-scroll-heading]');
            return headings.map(heading => heading.element);
        },
    });
    const motion = eventTarget({ matches: false });
    const window = eventTarget({
        matchMedia: () => motion,
        requestAnimationFrame(callback) {
            frames.set(++frameId, callback);
            return frameId;
        },
        cancelAnimationFrame(id) { frames.delete(id); },
        IntersectionObserver: observers ? class {
            constructor(callback) { intersections = callback; }
            observe() {}
        } : undefined,
    });
    runInNewContext(source, { document, window });

    return {
        document, motion, window, headings, operations,
        get pending() { return frames.size; },
        flush() {
            const callbacks = [...frames.values()];
            frames.clear();
            for (const callback of callbacks) callback();
        },
        visible(...indices) {
            intersections(headings.map(({ region }, index) => ({
                target: region,
                isIntersecting: indices.includes(index),
            })));
        },
        x(index) {
            const { left, regionWidth, offset } = headings[index].state;
            return left + regionWidth / 2 + offset;
        },
    };
}

test('a heading starts at the viewport center, even in an off-center wrapper', () => {
    const view = fixture([{ id: 'about', top: 760, left: 22, regionWidth: 310, inset: 40 }]);
    view.flush();
    assert.equal(view.x(0), 200);

    view.headings[0].state.top -= 200;
    view.window.emit('scroll');
    view.flush();
    assert.equal(view.x(0), 135);

    // Scrolling back produces the same positions, without a reset or wrap.
    view.headings[0].state.top += 100;
    view.window.emit('scroll');
    view.flush();
    assert.equal(view.x(0), 167.5);
});

test('a later block starts at the same point, independent of page scroll depth', () => {
    const view = fixture([{ id: 'early', top: 800 }, { id: 'deep', top: 9000 }]);
    view.visible(0);
    view.flush();
    const start = view.x(0);
    view.headings[0].state.top = -7400;
    view.headings[1].state.top = 800;
    view.operations.length = 0;
    view.visible(1);
    view.flush();
    assert.equal(view.x(1), start);
    assert.deepEqual(view.operations, ['region:deep', 'text:deep']);
});

test('many scroll events schedule one frame and batch reads before writes', () => {
    const view = fixture([{ id: 'a', top: 790 }, { id: 'b', top: 792 }, { id: 'off', top: 1500 }]);
    view.visible(0, 1);
    for (let index = 0; index < 12; index += 1) view.window.emit('scroll');
    assert.equal(view.pending, 1);
    view.flush();
    assert.equal(view.pending, 0);
    assert.deepEqual(view.operations, ['region:a', 'text:a', 'region:b', 'text:b', 'write:a', 'write:b']);

    view.operations.length = 0;
    view.window.emit('scroll');
    view.flush();
    assert.ok(view.operations.every(operation => !operation.startsWith('write:')));
});

test('reduced motion stays centered and a hidden tab does not render', () => {
    const view = fixture([{ id: 'title', top: 200 }]);
    view.flush();
    assert.ok(view.x(0) < 200);

    view.motion.matches = true;
    view.motion.emit('change');
    view.flush();
    assert.equal(view.x(0), 200);
    view.window.emit('scroll');
    assert.equal(view.pending, 0);

    view.motion.matches = false;
    view.motion.emit('change');
    assert.equal(view.pending, 1);
    view.document.hidden = true;
    view.document.emit('visibilitychange');
    assert.equal(view.pending, 0);
    view.window.emit('scroll');
    assert.equal(view.pending, 0);

    view.document.hidden = false;
    view.document.emit('visibilitychange');
    view.flush();
    assert.ok(view.x(0) < 200);
});

test('fallback handles resizing without IntersectionObserver', () => {
    const view = fixture([{ id: 'title', top: 800 }], { observers: false });
    view.flush();
    assert.equal(view.x(0), 200);

    view.document.documentElement.clientWidth = 750;
    view.window.emit('resize');
    view.flush();
    assert.equal(view.x(0), 375);
});
