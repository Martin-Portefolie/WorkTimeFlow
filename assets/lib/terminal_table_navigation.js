// Navigation operates on semantic table cells; it never replaces table markup.
// Tab enters the latest table, then advances between cells; while editing it saves first.
// Enter edits an editable cell, Enter saves through the row's update URL, Esc cancels.
// Shift+Tab moves backwards through editable cells, saving first while editing.
// Enum cells (e.g. project priority) also open a dropdown: Arrow Up/Down highlight
// an option, Enter/Tab or a click save it; typing filters the list and saves the text.
import { TerminalGridOptions } from './terminal_grid_options.js';

export class TerminalTableNavigation {
    constructor(output, input) {
        this.output = output;
        this.input = input;
        this.activeCell = null;
        this.lastCell = null;
        this.editingCell = null;
        this.onClick = event => {
            const cell = event.target.closest('td');
            if (cell && cell === this.editingCell) return;
            if (this.activeCell && this.rows.some(row => [...row.cells].includes(cell))) this.activate(cell);
        };
        output.addEventListener('click', this.onClick);
    }

    get table() { return [...this.output.querySelectorAll('table[data-terminal-grid]')].at(-1); }
    get rows() { return [...(this.table?.tBodies[0]?.rows || [])].filter(row => !row.hidden && [...row.cells].every(cell => cell.colSpan === 1)); }

    setEnabled(enabled) {
        this.clear();
        if (enabled) {
            const remembered = this.lastCell?.isConnected && this.rows.includes(this.lastCell.parentElement) ? this.lastCell : null;
            this.activate(remembered || this.rows[0]?.cells[0]);
        }
        return !enabled || this.activeCell !== null;
    }

    clear() {
        if (this.savingEdit) return;
        if (this.editingCell) this.cancelEdit();
        if (this.activeCell) {
            this.lastCell = this.activeCell;
            delete this.activeCell.dataset.gridActive;
            this.activeCell.removeAttribute('tabindex');
            this.activeCell.blur();
        }
        this.activeCell = null;
    }

    activate(cell) {
        if (!cell || this.savingEdit) return;
        this.clear();
        this.activeCell = cell;
        cell.dataset.gridActive = 'true';
        cell.tabIndex = 0;
        cell.focus({ preventScroll: true });
        cell.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    }

    isEditable(cell) {
        return Boolean(cell?.dataset.gridField && cell.parentElement?.dataset.gridUpdateUrl && !cell.hasAttribute('data-grid-readonly'));
    }

    startEdit(cell) {
        if (!this.isEditable(cell)) return;
        this.editingCell = cell;
        this.originalNodes = [...cell.childNodes];
        cell.dataset.gridEditing = 'true';
        cell.textContent = cell.dataset.gridValue ?? '';
        this.makeEditable(cell);
        cell.focus({ preventScroll: true });
        const range = document.createRange();
        range.selectNodeContents(cell);
        window.getSelection()?.removeAllRanges();
        window.getSelection()?.addRange(range);
        // Clicking elsewhere discards the edit without pulling focus back.
        this.onEditBlur = () => { if (!this.savingEdit && this.editingCell === cell) this.finishEdit(cell); };
        cell.addEventListener('blur', this.onEditBlur);
        const listbox = cell.dataset.gridOptions ? document.getElementById(cell.dataset.gridOptions) : null;
        // Picking an option with the mouse saves like Enter and keeps the cell selected.
        this.cellOptions = listbox ? new TerminalGridOptions(cell, listbox, () => this.saveEdit()) : null;
    }

    makeEditable(cell) {
        try {
            cell.contentEditable = 'plaintext-only';
        } catch {
            cell.contentEditable = 'true';
        }
    }

    finishEdit(cell, displayValue = null) {
        cell.removeEventListener('blur', this.onEditBlur);
        this.cellOptions?.close();
        this.cellOptions = null;
        cell.removeAttribute('contenteditable');
        delete cell.dataset.gridEditing;
        if (displayValue === null) cell.replaceChildren(...this.originalNodes);
        else cell.textContent = displayValue || '—';
        this.editingCell = null;
        this.originalNodes = null;
    }

    cancelEdit() {
        if (this.savingEdit) return;
        const cell = this.editingCell;
        if (!cell) return;
        this.finishEdit(cell);
        if (cell === this.activeCell) cell.focus({ preventScroll: true });
    }

    async saveEdit() {
        const cell = this.editingCell;
        if (!cell || this.savingEdit) return false;
        this.cellOptions?.applyHighlighted();
        const value = cell.textContent.trim();
        if (value === (cell.dataset.gridValue ?? '')) {
            this.cancelEdit();
            return true;
        }
        const row = cell.parentElement;
        const field = cell.dataset.gridField;
        const fallbackError = this.table?.dataset.gridError || '';
        const body = new FormData();
        body.append('_token', row.dataset.gridToken);
        body.append('_view', 'row');
        body.append(field, value);
        this.savingEdit = true;
        cell.contentEditable = 'false';
        cell.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(row.dataset.gridUpdateUrl, {
                method: 'POST',
                headers: { Accept: 'text/html, application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body,
            });
            if (response.redirected) throw new Error(fallbackError);
            if (!response.ok) {
                const result = await response.json().catch(() => ({}));
                throw new Error(result.error || fallbackError);
            }
            // The server-rendered row carries the normalised value (e.g. lower-cased email).
            const savedRow = new DOMParser().parseFromString(await response.text(), 'text/html');
            const savedInput = savedRow.querySelector(`[name="${field}"]`);
            const savedValue = savedInput?.value ?? value;
            cell.dataset.gridValue = savedValue;
            this.finishEdit(cell, savedInput?.dataset.gridDisplayValue ?? savedValue);
            this.refreshLinkedCells(row, cell, savedRow);
            cell.focus({ preventScroll: true });
            document.dispatchEvent(new CustomEvent('wtf:grid:saved', {
                detail: { resource: this.table?.dataset.gridResource, id: row.dataset.gridId, field, value: savedValue, savedRow },
            }));
            return true;
        } catch (error) {
            const message = document.createElement('p');
            message.className = 'text-red-400';
            message.setAttribute('role', 'alert');
            message.dataset.testid = 'terminal-grid-error';
            message.textContent = error.message || fallbackError;
            this.output.append(message);
            this.makeEditable(cell);
            cell.focus({ preventScroll: true });
            return false;
        } finally {
            this.savingEdit = false;
            cell.removeAttribute('aria-busy');
        }
    }

    // Some fields are derived from each other on the server (e.g. project time and budget);
    // the linked cells show the values from the saved row.
    refreshLinkedCells(row, cell, savedRow) {
        const linkedFields = (cell.dataset.gridLinked || '').split(' ').filter(Boolean);
        linkedFields.forEach(linkedField => {
            const linkedCell = row.querySelector(`td[data-grid-field="${linkedField}"]`);
            const savedInput = savedRow.querySelector(`[name="${linkedField}"]`);
            if (!linkedCell || !savedInput) return;
            linkedCell.dataset.gridValue = savedInput.value;
            linkedCell.textContent = (savedInput.dataset.gridDisplayValue ?? savedInput.value) || '—';
        });
    }

    keydown(event) {
        if (event.defaultPrevented || event.isComposing) return;
        if (this.editingCell && event.target === this.editingCell) {
            if (event.key === 'Enter') {
                event.preventDefault();
                this.saveEdit();
            } else if (event.key === 'Escape') {
                event.preventDefault();
                this.cancelEdit();
            } else if (event.key === 'Tab') {
                event.preventDefault();
                if (!event.ctrlKey && !event.metaKey && !event.altKey) this.saveAndAdvance(event.shiftKey ? -1 : 1);
            } else if (this.cellOptions && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
                event.preventDefault();
                this.cellOptions.move(event.key === 'ArrowDown' ? 1 : -1);
            }
            return;
        }
        if (event.key === 'Tab' && event.shiftKey && !event.ctrlKey && !event.metaKey && !event.altKey
            && this.activeCell && event.target === this.activeCell) {
            event.preventDefault();
            this.advance(this.activeCell, false, -1);
            return;
        }
        if (event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
        if (event.key === 'Tab') {
            if (event.target === this.input && this.rows.length) {
                event.preventDefault();
                this.setEnabled(true);
            } else if (this.activeCell && event.target === this.activeCell) {
                event.preventDefault();
                this.advance(this.activeCell);
            }
            return;
        }
        if (event.target !== this.activeCell) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            this.clear();
            this.input.focus();
            return;
        }
        if (event.key === 'Enter') {
            event.preventDefault();
            this.startEdit(this.activeCell);
            return;
        }
        const rows = this.rows;
        const rowIndex = rows.indexOf(this.activeCell.parentElement);
        if (rowIndex < 0) { this.clear(); return; }
        const columnIndex = this.activeCell.cellIndex;
        const moves = { ArrowLeft: [0, -1], ArrowRight: [0, 1], ArrowUp: [-1, 0], ArrowDown: [1, 0] };
        const move = moves[event.key];
        if (!move) return;
        event.preventDefault();
        this.activate(rows[rowIndex + move[0]]?.cells[columnIndex + move[1]]);
    }

    async saveAndAdvance(direction = 1) {
        const cell = this.editingCell;
        if (!await this.saveEdit()) return;
        this.advance(cell, true, direction);
    }

    advance(cell, edit = false, direction = 1) {
        if (this.savingEdit) return;
        const cells = this.rows.flatMap(row => [...row.cells]);
        const cellIndex = cells.indexOf(cell);
        const editableTable = Boolean(this.table?.dataset.gridResource);
        // A cell that left the table (e.g. re-rendered) must not restart at the first cell.
        const candidates = cellIndex < 0 ? [] : direction < 0 ? cells.slice(0, cellIndex).reverse() : cells.slice(cellIndex + 1);
        const nextCell = candidates.find(candidate => !editableTable || this.isEditable(candidate));
        if (nextCell) {
            this.activate(nextCell);
            if (edit) this.startEdit(nextCell);
        } else if (cellIndex >= 0) {
            // At either boundary, keep the cell selected; Esc leaves the table.
            this.activate(cell);
        } else {
            this.clear();
            this.input.focus();
        }
    }

    disconnect() {
        this.clear();
        this.output.removeEventListener('click', this.onClick);
    }
}
