const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('assets/hero-slider/index.js', 'utf8').replace("import Splide from '@splidejs/splide';", '');
function setup(reduce = false) {
    const made = [];
    class Splide {
        constructor(element, options) { this.element = element; this.options = options; this.Components = { Autoplay: { pause: () => { this.paused = true; } } }; made.push(this); }
        mount() { this.mounted = true; }
        destroy() { this.destroyed = true; }
    }
    let callback;
    class MutationObserver { constructor(fn) { callback = fn; } observe() {} }
    let motionCallback;
    const motion = { matches: reduce, addEventListener: (_, fn) => { motionCallback = fn; } };
    const elements = [];
    const document = { readyState: 'complete', documentElement: {}, querySelectorAll: () => elements.filter(e => e.isConnected) };
    const create = () => ({ isConnected: true, dataset: { autoplay: 'true', interval: '5000', loop: 'true', transition: 'fade', speed: '600', arrows: 'true', pagination: 'true', pauseHover: 'true', pauseFocus: 'true' }, querySelector: () => null });
    const one = create(), two = create(); elements.push(one, two);
    vm.runInNewContext(source, { Splide, MutationObserver, document, window: { matchMedia: () => motion } });
    return { made, one, two, create, elements, refresh: () => callback(), motion: matches => motionCallback({ matches }) };
}
test('instances indépendantes, injection et destruction', () => {
    const ui = setup();
    assert.equal(ui.made.length, 2);
    assert.equal(ui.made[0].options.type, 'fade');
    assert.equal(ui.made[0].options.rewind, true);
    ui.refresh(); assert.equal(ui.made.length, 2);
    ui.one.isConnected = false; ui.elements.push(ui.create()); ui.refresh();
    assert.equal(ui.made[0].destroyed, true); assert.equal(ui.made.length, 3);
    assert.equal(ui.made[1].destroyed, undefined);
});
test('mouvement réduit désactive la lecture et arrête les instances actives', () => {
    const reduced = setup(true); assert.equal(reduced.made[0].options.autoplay, false); assert.equal(reduced.made[0].options.speed, 0);
    const normal = setup(); assert.equal(normal.made[0].options.autoplay, true); normal.motion(true); assert.equal(normal.made[0].paused, true);
});
