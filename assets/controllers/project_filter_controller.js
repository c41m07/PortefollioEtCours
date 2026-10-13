import { Controller } from '@hotwired/stimulus';
export default class extends Controller {
    static targets = ['item', 'button', 'status'];
    filter(event) {
        const category = event.currentTarget.dataset.category;
        let count = 0;
        for (const item of this.itemTargets) {
            item.hidden = category !== 'all' && item.dataset.category !== category;
            if (!item.hidden) {
                count++;
            }
        }
        for (const button of this.buttonTargets) {
            button.setAttribute('aria-pressed', String(button === event.currentTarget));
        }
        this.statusTarget.textContent = `${count} projet${count > 1 ? 's' : ''} affiché${count > 1 ? 's' : ''}`;
    }
}
