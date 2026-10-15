import { Controller } from '@hotwired/stimulus';
export default class extends Controller {
    static targets = ['text'];
    static values = { words: Array };
    connect() {
        this.motion = matchMedia('(prefers-reduced-motion: reduce)');
        this.index = 0;
        this.change = () => {
            clearTimeout(this.timer);
            if (!this.motion.matches) {
                this.schedule();
            } else {
                this.textTarget.textContent = this.wordsValue[0];
            }
        };
        this.motion.addEventListener('change', this.change);
        this.change();
    }
    schedule() {
        this.timer = setTimeout(() => {
            if (document.hidden) {
                this.schedule();
                return;
            }
            const word = this.wordsValue[++this.index % this.wordsValue.length];
            let position = 0;
            const type = () => {
                this.textTarget.textContent = word.slice(0, ++position);
                if (position < word.length) {
                    this.timer = setTimeout(type, 55);
                } else {
                    this.schedule();
                }
            };
            type();
        }, 3300);
    }
    disconnect() {
        clearTimeout(this.timer);
        this.motion.removeEventListener('change', this.change);
    }
}
