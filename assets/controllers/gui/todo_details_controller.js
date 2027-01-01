import { Controller } from '@hotwired/stimulus';
import { showStatus } from '../../lib/form_status.js';

export default class extends Controller {
    static targets = ['dialog', 'feedback', 'content'];

    disconnect() {
        this.request?.abort();
    }

    async open(event) {
        this.dirty = false;
        this.dialogTarget.showModal();
        this.dialogTarget.scrollTop = 0;
        const request = new AbortController();
        this.request = request;
        const feedback = this.feedbackTarget;
        showStatus(feedback, feedback.dataset.loading, 'loading');
        try {
            const response = await fetch(event.currentTarget.dataset.url, { cache: 'no-store', signal: request.signal });
            if (!response.ok || response.redirected) throw new Error();
            const fragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            const content = fragment.querySelector('[data-testid="todo-details-content"]');
            if (!content) throw new Error();
            if (request.signal.aborted) return;
            this.contentTarget.replaceChildren(content);
            showStatus(feedback, '');
        } catch {
            if (!request.signal.aborted) showStatus(feedback, feedback.dataset.error, 'error');
        }
    }

    changed() {
        this.dirty = true;
    }

    close(event) {
        event.preventDefault();
        if (this.dirty && !window.confirm(this.feedbackTarget.dataset.discard)) return;
        this.request?.abort();
        this.dialogTarget.close();
        this.contentTarget.replaceChildren();
    }

    preventUpload(event) {
        event.preventDefault();
    }
}
