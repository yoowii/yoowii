import Splide from '@splidejs/splide';

const instances = new Map();
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
const bounded = (value, fallback, min, max) => {
    const number = Number(value);
    return Number.isFinite(number) ? Math.min(max, Math.max(min, number)) : fallback;
};
function mount(element) {
    if (instances.has(element)) return;
    const d = element.dataset;
    const fade = d.transition === 'fade';
    const loop = d.loop === 'true';
    const splide = new Splide(element, {
        type: fade ? 'fade' : (loop ? 'loop' : 'slide'),
        rewind: fade && loop,
        autoplay: d.autoplay === 'true' && !reduced.matches,
        interval: bounded(d.interval, 5000, 1000, 60000),
        speed: reduced.matches ? 0 : bounded(d.speed, 600, 0, 5000),
        arrows: d.arrows === 'true', pagination: d.pagination === 'true',
        pauseOnHover: d.pauseHover === 'true', pauseOnFocus: d.pauseFocus === 'true',
        keyboard: 'focused', drag: true,
        i18n: { prev: 'Diapositive précédente', next: 'Diapositive suivante', first: 'Première diapositive', last: 'Dernière diapositive', slideX: 'Aller à la diapositive %s', pageX: 'Aller à la page %s', play: 'Reprendre le défilement', pause: 'Mettre en pause le défilement', carousel: 'carrousel', select: 'Choisir une diapositive' },
    });
    instances.set(element, splide);
    try { splide.mount(); } catch (error) { instances.delete(element); throw error; }
    const toggle = element.querySelector('.splide__toggle');
    if (toggle && reduced.matches) toggle.hidden = true;
}
function refresh() {
    for (const [element, instance] of instances) {
        if (!element.isConnected) { instance.destroy(true); instances.delete(element); }
    }
    document.querySelectorAll('[data-hero-slider]').forEach(mount);
}
function start() {
    refresh();
    new MutationObserver(refresh).observe(document.documentElement, { childList: true, subtree: true });
}
reduced.addEventListener('change', (event) => {
    for (const [element, instance] of instances) {
        if (event.matches && instance.Components.Autoplay) instance.Components.Autoplay.pause();
        instance.options = { speed: event.matches ? 0 : bounded(element.dataset.speed, 600, 0, 5000) };
        const toggle = element.querySelector('.splide__toggle');
        if (toggle) toggle.hidden = event.matches;
    }
});
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true }); else start();
