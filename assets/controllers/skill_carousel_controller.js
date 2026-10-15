import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['slide', 'controls', 'status'];
    static values = { interval: { type: Number, default: 4000 } };

    connect() {
        this.index = 0;
        this.hovered = false;
        this.focused = false;
        this.visible = !('IntersectionObserver' in window);
        this.motion = matchMedia('(prefers-reduced-motion: reduce)');
        this.generation = 0;
        this.animations = [];
        this.motionChange = () => {
            this.cancelTransition();
            this.show();
            this.sync();
        };
        this.motion.addEventListener('change', this.motionChange);
        this.element.classList.add('is-carousel');
        this.controlsTarget.hidden = this.slideTargets.length < 2;
        this.show();

        if ('IntersectionObserver' in window) {
            this.observer = new IntersectionObserver((entries) => {
                this.visible = entries.some((entry) => entry.isIntersecting);
                this.sync();
            });
            this.observer.observe(this.element);
        }
        this.sync();
    }

    show(manual = false) {
        for (const [index, slide] of this.slideTargets.entries()) {
            slide.hidden = index !== this.index;
            slide.removeAttribute('aria-hidden');
        }
        this.statusTarget.setAttribute('aria-live', manual ? 'polite' : 'off');
        this.statusTarget.textContent =
            this.slideTargets[this.index].querySelector('span').textContent;
    }

    previous() {
        this.move(-1);
    }

    next() {
        this.move(1);
    }

    move(direction) {
        const next = (this.index + direction + this.slideTargets.length) % this.slideTargets.length;
        this.transitionTo(next, true, direction);
    }

    async transitionTo(next, manual = false, direction = 1) {
        this.cancelTransition();
        clearTimeout(this.timer);
        const generation = this.generation;
        const current = this.slideTargets[this.index];
        const incoming = this.slideTargets[next];
        const canAnimate = !this.motion.matches && typeof current.animate === 'function';
        if (next === this.index) {
            this.sync();
            return;
        }
        this.index = next;

        if (canAnimate) {
            incoming.hidden = false;
            current.setAttribute('aria-hidden', 'true');
            const timing = { duration: 650, easing: 'cubic-bezier(0.65, 0, 0.35, 1)' };
            this.animations = [
                current.animate(
                    [
                        { transform: 'translateX(0)' },
                        { transform: `translateX(${-direction * 100}%)` },
                    ],
                    timing,
                ),
                incoming.animate(
                    [
                        { transform: `translateX(${direction * 100}%)` },
                        { transform: 'translateX(0)' },
                    ],
                    timing,
                ),
            ];
            await Promise.all(
                this.animations.map((animation) => animation.finished.catch(() => {})),
            );
            if (generation !== this.generation) {
                return;
            }
            this.animations = [];
        }
        this.show(manual);
        this.sync();
    }

    cancelTransition() {
        this.generation++;
        for (const animation of this.animations ?? []) {
            animation.cancel();
        }
        this.animations = [];
        this.show();
    }

    enter() {
        this.hovered = true;
        this.sync();
    }

    leave() {
        this.hovered = false;
        this.sync();
    }

    focus() {
        this.focused = true;
        this.sync();
    }

    blur(event) {
        this.focused = this.element.contains(event.relatedTarget);
        this.sync();
    }

    sync() {
        clearTimeout(this.timer);
        if (
            this.animations.length > 0 ||
            this.motion.matches ||
            this.hovered ||
            this.focused ||
            !this.visible ||
            document.hidden ||
            this.slideTargets.length < 2
        ) {
            return;
        }
        this.timer = setTimeout(() => {
            this.transitionTo((this.index + 1) % this.slideTargets.length);
        }, this.intervalValue);
    }

    disconnect() {
        clearTimeout(this.timer);
        this.cancelTransition();
        this.observer?.disconnect();
        this.motion.removeEventListener('change', this.motionChange);
        this.element.classList.remove('is-carousel');
        this.controlsTarget.hidden = true;
        for (const slide of this.slideTargets) {
            slide.hidden = false;
            slide.removeAttribute('aria-hidden');
        }
    }
}
