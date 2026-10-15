import { Controller } from '@hotwired/stimulus';
export default class extends Controller {
    connect() {
        if (
            matchMedia('(prefers-reduced-motion: reduce)').matches ||
            !('IntersectionObserver' in window)
        ) {
            return;
        }
        this.element.classList.add('reveal-pending');
        this.observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    this.show();
                }
            },
            { threshold: 0.08 },
        );
        this.observer.observe(this.element);
        // Le contenu redevient visible même si l'observation échoue.
        this.fallback = setTimeout(() => this.show(), 5000);
    }
    show() {
        this.element.classList.remove('reveal-pending');
        this.element.classList.add('reveal-visible');
        this.observer?.disconnect();
        clearTimeout(this.fallback);
    }
    disconnect() {
        this.observer?.disconnect();
        clearTimeout(this.fallback);
        this.element.classList.remove('reveal-pending');
    }
}
