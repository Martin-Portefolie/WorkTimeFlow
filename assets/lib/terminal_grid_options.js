// Dropdown for a terminal cell with an enum value (ARIA combobox pattern).
// The cell stays a text editor, so a typed value is saved as written; the listbox
// offers the same values. Twig renders the options; this only filters, highlights
// and positions them. Focus never leaves the cell.
export class TerminalGridOptions {
    constructor(cell, listbox, onPick) {
        this.cell = cell;
        this.listbox = listbox;
        this.activeOption = null;
        // Typing a new value drops the highlight, so Tab/Enter save the typed text.
        this.onInput = () => this.filter(cell.textContent);
        // Keeps focus in the cell; its blur handler would otherwise cancel the edit.
        this.onPointerDown = event => event.preventDefault();
        this.onClick = event => {
            const option = event.target.closest('[role="option"]');
            if (!option || option.hidden) return;
            this.highlight(option);
            onPick();
        };
        // The listbox is fixed-positioned, so it follows the cell when the output scrolls.
        this.onReposition = () => this.position();
        cell.setAttribute('role', 'combobox');
        cell.setAttribute('aria-autocomplete', 'list');
        cell.setAttribute('aria-controls', listbox.id);
        cell.addEventListener('input', this.onInput);
        listbox.addEventListener('mousedown', this.onPointerDown);
        listbox.addEventListener('click', this.onClick);
        window.addEventListener('scroll', this.onReposition, true);
        window.addEventListener('resize', this.onReposition);
        this.filter('');
        // The stored value starts highlighted, so Tab without changes keeps it.
        this.highlight(this.options.find(option => option.dataset.gridOptionValue === (cell.dataset.gridValue ?? '')) ?? null);
    }

    get options() { return [...this.listbox.querySelectorAll('[role="option"]')]; }

    // Matches the enum value and its translated label. Without matches the list closes,
    // and Tab/Enter save the typed text so the server can reject it.
    filter(text) {
        const query = text.trim().toLocaleLowerCase();
        this.highlight(null);
        const visibleOptions = this.options.filter(option => {
            option.hidden = query !== '' && !option.textContent.toLocaleLowerCase().includes(query);
            return !option.hidden;
        });
        this.setExpanded(visibleOptions.length > 0);
    }

    setExpanded(expanded) {
        this.listbox.hidden = !expanded;
        this.cell.setAttribute('aria-expanded', String(expanded));
        if (expanded) this.position();
    }

    move(step) {
        const visibleOptions = this.options.filter(option => !option.hidden);
        if (!visibleOptions.length) return;
        const index = visibleOptions.indexOf(this.activeOption);
        const nextIndex = index < 0
            ? (step > 0 ? 0 : visibleOptions.length - 1)
            : Math.min(Math.max(index + step, 0), visibleOptions.length - 1);
        this.highlight(visibleOptions[nextIndex]);
    }

    highlight(option) {
        this.activeOption?.setAttribute('aria-selected', 'false');
        this.activeOption = option;
        if (!option) {
            this.cell.removeAttribute('aria-activedescendant');
            return;
        }
        option.setAttribute('aria-selected', 'true');
        this.cell.setAttribute('aria-activedescendant', option.id);
        option.scrollIntoView({ block: 'nearest' });
    }

    // Puts the highlighted option's value in the cell, so the normal cell save sends it.
    applyHighlighted() {
        if (this.activeOption) this.cell.textContent = this.activeOption.dataset.gridOptionValue;
    }

    position() {
        const bounds = this.cell.getBoundingClientRect();
        Object.assign(this.listbox.style, { left: `${bounds.left}px`, top: `${bounds.bottom}px`, minWidth: `${bounds.width}px` });
    }

    close() {
        this.highlight(null);
        this.listbox.hidden = true;
        this.cell.removeEventListener('input', this.onInput);
        this.listbox.removeEventListener('mousedown', this.onPointerDown);
        this.listbox.removeEventListener('click', this.onClick);
        window.removeEventListener('scroll', this.onReposition, true);
        window.removeEventListener('resize', this.onReposition);
        ['role', 'aria-autocomplete', 'aria-controls', 'aria-expanded'].forEach(attribute => this.cell.removeAttribute(attribute));
    }
}
