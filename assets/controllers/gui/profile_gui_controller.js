import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['item', 'panel', 'content', 'week', 'weeklyTotal', 'weekDate', 'project', 'activeCount'];

    connect() {
        const date = new URL(location.href).searchParams.get('date');
        if (date && /^\d{4}-\d{2}-\d{2}$/.test(date)) {
            this.weekTarget.dataset.date = date;
            this.itemTargets.find(item => item.getAttribute('aria-controls') === 'profile-time').click();
        }
    }

    weekDateTargetConnected(element) {
        const formatter = new Intl.DateTimeFormat(element.parentElement.lang, {
            day: 'numeric', month: 'long', timeZone: 'UTC',
        });
        element.textContent = formatter.format(new Date(element.dateTime));
    }

    updateActiveCount(event) {
        this.activeCountTarget.textContent = event.detail.activeCount;
    }

    disconnect() {
        this.weekRequest?.abort();
    }

    // Keep the terminal in place while switching the visible workspace panel.
    select(event) {
        const button = event.currentTarget;
        const panelId = button.getAttribute('aria-controls');
        const selected = this.itemTargets.find(item => item.getAttribute('aria-controls') === panelId);

        this.itemTargets.forEach(item => item.removeAttribute('aria-current'));
        selected.setAttribute('aria-current', 'page');
        this.panelTargets.forEach(panel => {
            panel.hidden = panel.id !== panelId;
        });
        this.contentTarget.scrollTop = 0;
        if (panelId === 'profile-kanban' && button.hasAttribute('value') && this.hasProjectTarget) {
            this.projectTarget.value = button.value;
            this.projectTarget.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (panelId === 'profile-time') {
            if (button.hasAttribute('data-current-week')) this.loadWeek('');
            else this.refreshWeek();
        } else {
            this.weekRequest?.abort();
            this.weekTarget.removeAttribute('aria-busy');
            this.rememberDate(null);
        }
        if (button !== selected) selected.focus({ preventScroll: true });
    }

    rememberDate(date) {
        const url = new URL(location.href);
        if (date) url.searchParams.set('date', date);
        else url.searchParams.delete('date');
        if (url.href !== location.href) history.replaceState(history.state, '', url);
    }

    navigateWeek(event) {
        const control = event.currentTarget;
        if (control.reportValidity()) this.loadWeek(control.value);
    }

    refreshWeek() {
        return this.loadWeek(this.weekTarget.dataset.date);
    }

    async loadWeek(date) {
        const week = this.weekTarget;
        if (week.closest('[hidden]')) return;
        this.weekRequest?.abort();
        const request = new AbortController();
        this.weekRequest = request;
        week.setAttribute('aria-busy', 'true');
        try {
            const url = new URL(week.dataset.url, location.href);
            if (date) url.searchParams.set('date', date);
            const response = await fetch(url, { cache: 'no-store', signal: request.signal });
            if (!response.ok || response.redirected) throw new Error('Week unavailable');
            const result = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (request.signal.aborted) return;
            const replacement = result.querySelector('[data-gui--profile-gui-target="week"]');
            if (replacement.dataset.currentWeek === 'true') {
                this.weeklyTotalTarget.textContent = replacement.querySelector('[data-week-minutes]').textContent;
            }
            const focused = week.contains(document.activeElement) ? document.activeElement.id : null;
            this.rememberDate(replacement.dataset.date);
            week.replaceWith(replacement);
            if (focused) document.getElementById(focused)?.focus({ preventScroll: true });
        } catch {
            if (request.signal.aborted) return;
            const input = week.querySelector('input[type="date"]');
            input.value = input.defaultValue;
            week.dataset.date = input.value;
            week.querySelector('[role="alert"]').textContent = week.dataset.error;
        } finally {
            if (!request.signal.aborted) week.removeAttribute('aria-busy');
        }
    }
}
