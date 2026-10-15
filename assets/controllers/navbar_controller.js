import { Controller } from '@hotwired/stimulus';
export default class extends Controller {
    static targets = ['toggle', 'menu', 'link'];
    connect() {
        this.close();
        this.scroll();
        this.media = matchMedia('(min-width: 992px)');
        this.resize = () => this.close();
        this.media.addEventListener('change', this.resize);
        this.keydown = (event) => {
            if (
                event.key === 'Escape' &&
                this.toggleTarget.getAttribute('aria-expanded') === 'true'
            ) {
                this.close();
                this.toggleTarget.focus();
            }
        };
        document.addEventListener('keydown', this.keydown);
        if ('IntersectionObserver' in window) {
            this.observer = new IntersectionObserver(
                (entries) => {
                    for (const entry of entries) {
                        if (!entry.isIntersecting) {
                            continue;
                        }
                        for (const link of this.linkTargets) {
                            if (link.hash === `#${entry.target.id}`) {
                                link.setAttribute('aria-current', 'location');
                            } else {
                                link.removeAttribute('aria-current');
                            }
                        }
                    }
                },
                { rootMargin: '-15% 0px -55% 0px' },
            );
            for (const section of document.querySelectorAll('main > section[id]')) {
                this.observer.observe(section);
            }
        }
    }
    scroll() {
        this.element.classList.toggle('is-scrolled', window.scrollY > 20);
    }
    toggle() {
        const open = this.toggleTarget.getAttribute('aria-expanded') !== 'true';
        this.toggleTarget.setAttribute('aria-expanded', String(open));
        this.menuTarget.classList.toggle('is-collapsed', !open);
    }
    close() {
        this.toggleTarget.setAttribute('aria-expanded', 'false');
        this.menuTarget.classList.add('is-collapsed');
    }
    disconnect() {
        this.observer?.disconnect();
        this.media.removeEventListener('change', this.resize);
        document.removeEventListener('keydown', this.keydown);
    }
}
