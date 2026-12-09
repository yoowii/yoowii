const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('public/yoowii/product-section/product-section.js', 'utf8');

function setup(options = {}) {
    const timers = new Map();
    let nextTimer = 1;
    class Element extends EventTarget {
        constructor() { super(); this.dataset = {}; this.attributes = {}; this.children = []; this.isConnected = true; this.disabled = false; }
        setAttribute(name, value) { this.attributes[name] = value; }
        removeAttribute(name) { delete this.attributes[name]; }
        append(element) { this.children.push(element); }
        replaceChildren() { this.children = []; }
        querySelectorAll(selector) { return selector === 'button' ? this.children : []; }
        contains(element) { return element === this || this.children.includes(element); }
    }
    const root = new Element();
    root.dataset = {loop: String(options.loop ?? false), autoplay: String(options.autoplay ?? false), delay: '5000', pauseOnHover: 'true'};
    const viewport = new Element();
    viewport.clientWidth = options.viewportWidth ?? 200;
    viewport.scrollWidth = (options.count ?? 5) * 100;
    viewport.scrollLeft = 0;
    const items = Array.from({length: options.count ?? 5}, (_, i) => ({offsetLeft: i * 100, getBoundingClientRect: () => ({width: 100})}));
    viewport.querySelectorAll = () => items;
    viewport.scrollTo = ({left}) => { viewport.scrollLeft = left; viewport.dispatchEvent(new Event('scroll')); };
    const prev = new Element();
    const next = new Element();
    const pagination = new Element();
    root.querySelector = selector => ({'.yoowii-product-section__carousel': viewport, '[data-product-section-prev]': prev, '[data-product-section-next]': next, '[data-product-section-pagination]': pagination}[selector]);
    root.contains = element => [root, viewport, prev, next, ...pagination.children].includes(element);
    let second;
    if (options.two) {
        const secondRoot = new Element();
        secondRoot.dataset = {loop: 'true', autoplay: 'true', delay: '5000', pauseOnHover: 'true'};
        const secondViewport = new Element();
        secondViewport.clientWidth = 200;
        secondViewport.scrollWidth = 500;
        secondViewport.scrollLeft = 0;
        secondViewport.querySelectorAll = () => items;
        secondViewport.scrollTo = ({left}) => { secondViewport.scrollLeft = left; secondViewport.dispatchEvent(new Event('scroll')); };
        const secondPrev = new Element();
        const secondNext = new Element();
        const secondPagination = new Element();
        secondRoot.querySelector = selector => ({'.yoowii-product-section__carousel': secondViewport, '[data-product-section-prev]': secondPrev, '[data-product-section-next]': secondNext, '[data-product-section-pagination]': secondPagination}[selector]);
        secondRoot.contains = element => [secondRoot, secondViewport, secondPrev, secondNext, ...secondPagination.children].includes(element);
        second = {root: secondRoot, viewport: secondViewport, next: secondNext};
    }
    const document = new EventTarget();
    document.readyState = 'complete';
    document.documentElement = new Element();
    document.activeElement = null;
    document.querySelectorAll = () => [root, second?.root].filter(item => item?.isConnected);
    document.createElement = () => new Element();
    const window = new EventTarget();
    const motion = new EventTarget();
    motion.matches = options.reduced ?? false;
    window.matchMedia = () => motion;
    let disconnected = false;
    class ResizeObserver { observe() {} disconnect() { disconnected = true; } }
    window.ResizeObserver = ResizeObserver;
    class MutationObserver { observe() {} }
    const context = {window, document, ResizeObserver, MutationObserver, AbortController, Event, getComputedStyle: () => ({columnGap: '0'}), queueMicrotask: fn => fn(), setTimeout: fn => { const id = nextTimer++; timers.set(id, fn); return id; }, clearTimeout: id => timers.delete(id)};
    vm.runInNewContext(source, context);
    return {root, viewport, prev, next, pagination, second, window, document, motion, timers, runTimer() { const [id, fn] = timers.entries().next().value; timers.delete(id); fn(); }, disconnected: () => disconnected, rerun() { vm.runInNewContext(source, context); }};
}

test('deux carrousels sur la même page restent indépendants', () => {
    const ui = setup({two: true, autoplay: true, loop: true});
    assert.equal(ui.timers.size, 2);
    ui.next.dispatchEvent(new Event('click'));
    assert.equal(ui.viewport.scrollLeft, 200);
    assert.equal(ui.second.viewport.scrollLeft, 0);
    ui.second.next.dispatchEvent(new Event('click'));
    assert.equal(ui.second.viewport.scrollLeft, 200);
    ui.rerun();
    assert.equal(ui.timers.size, 2);
});

test('pagination, navigation et limites sans boucle', () => {
    const ui = setup();
    assert.equal(ui.pagination.children.length, 3);
    assert.equal(ui.prev.disabled, true);
    assert.equal(ui.pagination.children[0].attributes['aria-current'], 'true');
    ui.next.dispatchEvent(new Event('click'));
    assert.equal(ui.viewport.scrollLeft, 200);
    ui.next.dispatchEvent(new Event('click'));
    assert.equal(ui.viewport.scrollLeft, 300);
    assert.equal(ui.next.disabled, true);
    ui.prev.dispatchEvent(new Event('click'));
    assert.equal(ui.viewport.scrollLeft, 200);
    const key = new Event('keydown', {cancelable: true});
    Object.defineProperty(key, 'key', {value: 'ArrowRight'});
    ui.viewport.dispatchEvent(key);
    assert.equal(ui.viewport.scrollLeft, 300);
    assert.equal(key.defaultPrevented, true);
    assert.equal(ui.timers.size, 0);
});

test('autoplay, pause, reprise et nettoyage', () => {
    const ui = setup({autoplay: true, loop: true});
    assert.equal(ui.timers.size, 1);
    ui.runTimer();
    assert.equal(ui.viewport.scrollLeft, 200);
    ui.root.dispatchEvent(new Event('mouseenter'));
    assert.equal(ui.timers.size, 0);
    ui.root.dispatchEvent(new Event('mouseleave'));
    assert.equal(ui.timers.size, 1);
    ui.document.activeElement = ui.next;
    ui.root.dispatchEvent(new Event('focusin'));
    assert.equal(ui.timers.size, 0);
    ui.document.activeElement = null;
    ui.root.dispatchEvent(new Event('focusout'));
    assert.equal(ui.timers.size, 1);
    ui.rerun();
    assert.equal(ui.timers.size, 1);
    ui.root.isConnected = false;
    ui.window.yoowiiProductCarouselRuntime.scan();
    assert.equal(ui.timers.size, 0);
    assert.equal(ui.disconnected(), true);
});

test('sans boucle, la lecture automatique s’arrête en fin de liste', () => {
    const ui = setup({autoplay: true, loop: false});
    ui.runTimer();
    ui.runTimer();
    assert.equal(ui.viewport.scrollLeft, 300);
    assert.equal(ui.next.disabled, true);
    assert.equal(ui.timers.size, 0);
});

test('le mouvement réduit désactive la lecture automatique', () => {
    const ui = setup({autoplay: true, reduced: true});
    assert.equal(ui.timers.size, 0);
});

test('pagination par groupe aux tailles mobile, tablette et ordinateur', () => {
    assert.equal(setup({viewportWidth: 100}).pagination.children.length, 5);
    assert.equal(setup({viewportWidth: 200}).pagination.children.length, 3);
    assert.equal(setup({viewportWidth: 400}).pagination.children.length, 2);
    assert.equal(setup({viewportWidth: 100, count: 1}).pagination.children.length, 0);
    assert.equal(setup({viewportWidth: 100, count: 0}).pagination.children.length, 0);
});
