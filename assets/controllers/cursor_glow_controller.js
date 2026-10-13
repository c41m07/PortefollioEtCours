import { Controller } from '@hotwired/stimulus';
export default class extends Controller {
    connect() {
        this.media = matchMedia(
            '(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)',
        );
        this.move = (event) => {
            if (!this.media.matches || this.frame) {
                return;
            }
            this.frame = requestAnimationFrame(() => {
                this.element.style.setProperty('--pointer-x', `${event.clientX}px`);
                this.element.style.setProperty('--pointer-y', `${event.clientY}px`);
                this.frame = null;
            });
        };
        this.change = () => this.element.classList.toggle('has-cursor-glow', this.media.matches);
        this.media.addEventListener('change', this.change);
        this.change();
        window.addEventListener('pointermove', this.move, { passive: true });
    }
    disconnect() {
        cancelAnimationFrame(this.frame);
        window.removeEventListener('pointermove', this.move);
        this.media.removeEventListener('change', this.change);
        this.element.classList.remove('has-cursor-glow');
    }
}
