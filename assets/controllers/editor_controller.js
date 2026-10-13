import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['code', 'status'];

    connect() {
        this.motion = matchMedia('(prefers-reduced-motion: reduce)');
        this.original = this.codeTarget.innerHTML;
        this.change = () => this.start();
        this.motion.addEventListener('change', this.change);
        this.start();
    }

    start() {
        clearTimeout(this.timer);
        this.restore();
        if (this.motion.matches) {
            return;
        }
        // Preserve syntax colours and the full editor height while revealing text.
        this.characters = [];
        const textNodes = [];
        const nodes = document.createTreeWalker(this.codeTarget, NodeFilter.SHOW_TEXT);
        while (nodes.nextNode()) {
            textNodes.push(nodes.currentNode);
        }
        for (const node of textNodes) {
            const fragment = document.createDocumentFragment();
            for (const character of node.textContent) {
                const span = document.createElement('span');
                span.textContent = character;
                span.className = 'editor-character';
                fragment.append(span);
                this.characters.push(span);
            }
            node.replaceWith(fragment);
        }
        this.position = 0;
        this.element.classList.add('is-typing');
        this.statusTarget.textContent = 'Écriture du code…';
        this.type();
    }

    type() {
        if (document.hidden) {
            this.timer = setTimeout(() => this.type(), 150);
            return;
        }
        this.cursor?.classList.remove('editor-cursor');
        for (let count = 0; count < 3 && this.position < this.characters.length; count++) {
            this.cursor = this.characters[this.position++];
            this.cursor.classList.add('is-written');
        }
        if (this.position < this.characters.length) {
            this.cursor.classList.add('editor-cursor');
            this.timer = setTimeout(() => this.type(), 28);
        } else {
            this.element.classList.remove('is-typing');
            this.statusTarget.textContent = 'Prêt à construire';
        }
    }

    restore() {
        this.codeTarget.innerHTML = this.original;
        this.element.classList.remove('is-typing');
        this.statusTarget.textContent = 'Prêt à construire';
    }

    disconnect() {
        clearTimeout(this.timer);
        this.motion.removeEventListener('change', this.change);
        this.restore();
    }
}
