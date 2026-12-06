import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['rows', 'newRow', 'empty'];

    add() {
        let row = this.rowsTarget.querySelector('[data-client-row="new"]');
        if (!row) {
            row = this.newRowTarget.content.firstElementChild.cloneNode(true);
            this.rowsTarget.prepend(row);
            const rows = [...this.rowsTarget.querySelectorAll('[data-client-row]')];
            rows.slice(25).forEach(clientRow => { clientRow.hidden = true; });
        }
        this.emptyTarget.hidden = true;
        row.querySelector('input[name="name"]').focus();
        row.scrollIntoView({ block: 'nearest' });
    }

    cancel(event) {
        event.currentTarget.closest('[data-client-row="new"]').remove();
        this.rowsTarget.querySelectorAll('[data-client-row]').forEach((row, index) => { row.hidden = index >= 25; });
        this.emptyTarget.hidden = this.rowsTarget.querySelector('[data-client-row]') !== null;
    }
}
