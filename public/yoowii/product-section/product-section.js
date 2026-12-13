(() => {
    if (window.yoowiiProductCarouselRuntime) {
        window.yoowiiProductCarouselRuntime.scan();
        return;
    }

    class ProductCarousel {
        constructor(root) {
            this.root = root;
            this.viewport = root.querySelector('.yoowii-product-section__carousel');
            this.prev = root.querySelector('[data-product-section-prev]');
            this.next = root.querySelector('[data-product-section-next]');
            this.pagination = root.querySelector('[data-product-section-pagination]');
            this.abort = new AbortController();
            this.motion = window.matchMedia('(prefers-reduced-motion: reduce)');
            this.positions = [0];
            this.hovered = false;
            this.interacting = false;
            this.timer = null;
            this.interactionTimer = null;
            this.loop = root.dataset.loop !== 'false';
            this.autoplay = root.dataset.autoplay === 'true';
            this.pauseOnHover = root.dataset.pauseOnHover !== 'false';
            this.delay = Math.max(1000, Math.min(60000, Number(root.dataset.delay) || 5000));
        }

        connect() {
            if (!this.viewport) return;
            const options = {signal: this.abort.signal};
            this.prev?.addEventListener('click', () => this.move(-1), options);
            this.next?.addEventListener('click', () => this.move(1), options);
            this.viewport.addEventListener('scroll', () => { this.update(); this.schedule(); }, options);
            this.viewport.addEventListener('keydown', event => {
                if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
                event.preventDefault();
                this.move(event.key === 'ArrowLeft' ? -1 : 1);
            }, options);
            this.root.addEventListener('mouseenter', () => { this.hovered = true; this.schedule(); }, options);
            this.root.addEventListener('mouseleave', () => { this.hovered = false; this.schedule(); }, options);
            this.root.addEventListener('focusin', () => this.schedule(), options);
            this.root.addEventListener('focusout', () => queueMicrotask(() => this.schedule()), options);
            this.root.addEventListener('pointerdown', () => { this.interacting = true; this.schedule(); }, options);
            const finishInteraction = () => {
                clearTimeout(this.interactionTimer);
                this.interactionTimer = setTimeout(() => { this.interacting = false; this.schedule(); }, 1500);
            };
            window.addEventListener('pointerup', finishInteraction, options);
            window.addEventListener('pointercancel', finishInteraction, options);
            window.addEventListener('resize', () => this.measure(), options);
            this.motion.addEventListener?.('change', () => this.schedule(), options);
            if (window.ResizeObserver) {
                this.resizeObserver = new ResizeObserver(() => this.measure());
                this.resizeObserver.observe(this.viewport);
            }
            this.measure();
        }

        disconnect() {
            this.abort.abort();
            this.resizeObserver?.disconnect();
            clearTimeout(this.timer);
            clearTimeout(this.interactionTimer);
        }

        measure() {
            const items = Array.from(this.viewport.querySelectorAll('.yoowii-product-section__item'));
            this.items = items;
            const max = Math.max(0, this.viewport.scrollWidth - this.viewport.clientWidth);
            const gap = parseFloat(getComputedStyle(this.viewport).columnGap) || 0;
            const width = items[0]?.getBoundingClientRect().width || 0;
            const visible = width ? Math.max(1, Math.floor((this.viewport.clientWidth + gap + 1) / (width + gap))) : 1;
            const first = items[0]?.offsetLeft || 0;
            const positions = [0];
            for (let index = visible; index < items.length; index += visible) {
                const position = Math.min(max, Math.max(0, items[index].offsetLeft - first));
                if (position > positions[positions.length - 1] + 1) positions.push(position);
            }
            if (max > positions[positions.length - 1] + 1) positions.push(max);
            this.positions = positions;
            this.renderDots();
            this.update();
            this.schedule();
        }

        index() {
            const scroll = this.viewport.scrollLeft;
            return this.positions.reduce((best, value, index) => Math.abs(value - scroll) < Math.abs(this.positions[best] - scroll) ? index : best, 0);
        }

        move(delta) {
            let index = this.index() + delta;
            if (this.loop) index = (index + this.positions.length) % this.positions.length;
            else index = Math.max(0, Math.min(this.positions.length - 1, index));
            this.go(index);
        }

        go(index) {
            this.viewport.scrollTo({left: this.positions[index], behavior: this.motion.matches ? 'auto' : 'smooth'});
            this.schedule();
        }

        renderDots() {
            if (!this.pagination) return;
            this.pagination.replaceChildren();
            if (this.positions.length < 2) return;
            this.positions.forEach((_, index) => {
                const dot = document.createElement('button');
                dot.type = 'button';
                dot.className = 'yoowii-carousel__dot';
                dot.setAttribute('aria-label', `Afficher la page ${index + 1} sur ${this.positions.length}`);
                dot.addEventListener('click', () => this.go(index), {signal: this.abort.signal});
                this.pagination.append(dot);
            });
        }

        update() {
            const index = this.index();
            if (this.prev) this.prev.disabled = this.positions.length < 2 || (!this.loop && index === 0);
            if (this.next) this.next.disabled = this.positions.length < 2 || (!this.loop && index === this.positions.length - 1);
            this.pagination?.querySelectorAll('button').forEach((dot, dotIndex) => {
                if (dotIndex === index) dot.setAttribute('aria-current', 'true');
                else dot.removeAttribute('aria-current');
            });
        }

        schedule() {
            clearTimeout(this.timer);
            this.timer = null;
            if (!this.autoplay || this.motion.matches || this.positions.length < 2 || this.interacting || (this.pauseOnHover && this.hovered) || this.root.contains(document.activeElement) || (!this.loop && this.index() === this.positions.length - 1)) return;
            this.timer = setTimeout(() => { this.timer = null; this.move(1); }, this.delay);
        }
    }

    const instances = new Map();
    const scan = () => {
        instances.forEach((instance, root) => {
            if (!root.isConnected || root.querySelector('.yoowii-product-section__carousel') !== instance.viewport) {
                instance.disconnect();
                instances.delete(root);
            }
        });
        document.querySelectorAll('[data-product-carousel]').forEach(root => {
            if (!instances.has(root)) {
                const instance = new ProductCarousel(root);
                if (!instance.viewport) return;
                instances.set(root, instance);
                instance.connect();
            } else {
                const instance = instances.get(root);
                const items = Array.from(instance.viewport.querySelectorAll('.yoowii-product-section__item'));
                if (!instance.items || items.length !== instance.items.length || items.some((item, index) => item !== instance.items[index])) instance.measure();
            }
        });
    };
    window.yoowiiProductCarouselRuntime = {scan};
    const start = () => {
        scan();
        new MutationObserver(scan).observe(document.documentElement, {childList: true, subtree: true});
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once: true});
    else start();
})();
