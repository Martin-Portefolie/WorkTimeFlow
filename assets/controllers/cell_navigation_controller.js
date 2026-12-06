import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['toggle'];

    connect() {
        this.onCommand = event => {
            event.detail.handled = true;
            this.setEnabled(event.detail.enabled);
        };
        document.addEventListener('wtf:grid:mode', this.onCommand);
        this.observer = new MutationObserver(() => {
            if (this.enabled) this.prepare();
        });
        this.observer.observe(this.element, { childList: true, subtree: true });
    }

    disconnect() {
        document.removeEventListener('wtf:grid:mode', this.onCommand);
        this.observer.disconnect();
    }

    get cells() {
        return [...this.element.querySelectorAll('[data-client-row]:not([hidden]) > td > input')];
    }

    toggle() { this.setEnabled(!this.enabled); }

    setEnabled(enabled) {
        this.enabled = enabled;
        this.toggleTarget.setAttribute('aria-pressed', String(enabled));
        if (enabled) {
            this.prepare();
            this.activate(this.cells[0]);
        } else {
            this.element.querySelectorAll('[data-grid-cell]').forEach(cell => {
                cell.readOnly = false;
                cell.removeAttribute('tabindex');
                delete cell.dataset.gridCell;
                delete cell.dataset.gridActive;
            });
        }
    }

    prepare() {
        this.cells.forEach(cell => {
            cell.readOnly = true;
            cell.dataset.gridCell = '';
            cell.tabIndex = cell.dataset.gridActive === 'true' ? 0 : -1;
        });
        if (!this.cells.some(cell => cell.dataset.gridActive === 'true')) {
            const previous = this.cells.find(cell => cell.id === this.activeId);
            this.activate(previous || this.cells[0], false);
        }
    }

    activate(cell, focus = true) {
        if (!cell) return;
        this.cells.forEach(candidate => {
            candidate.dataset.gridActive = String(candidate === cell);
            candidate.tabIndex = candidate === cell ? 0 : -1;
        });
        this.activeId = cell.id;
        if (focus) {
            cell.focus({ preventScroll: true });
            cell.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        }
    }

    select(event) {
        if (this.enabled && this.cells.includes(event.target)) this.activate(event.target);
    }

    navigate(event) {
        if (!this.enabled || event.ctrlKey || event.metaKey || event.altKey || event.isComposing) return;
        const cells = this.cells;
        const index = cells.indexOf(event.target);
        if (index < 0) return;
        if (event.key === 'Enter') { event.preventDefault(); return; }
        const offsets = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -8, ArrowDown: 8 };
        if (!(event.key in offsets)) return;
        event.preventDefault();
        if (event.key === 'ArrowLeft' && index % 8 === 0) return;
        if (event.key === 'ArrowRight' && index % 8 === 7) return;
        this.activate(cells[index + offsets[event.key]]);
    }
}
