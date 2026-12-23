import { Controller } from '@hotwired/stimulus';
import { showStatus, clearStatusTimer } from '../lib/form_status.js';
import { listenForGridSaves } from '../lib/grid_sync.js';

// Money is handled as whole cents (BigInt), so no amount is rounded through floating point.
// The rules mirror ProjectEstimateCalculator; the server stays authoritative on save.
function toCents(amount) {
    const match = /^(\d{1,13})(?:[.,](\d{1,2}))?$/.exec(String(amount ?? '').trim());
    return match ? BigInt(match[1]) * 100n + BigInt((match[2] ?? '').padEnd(2, '0')) : null;
}

function formatCents(cents) {
    return `${cents / 100n}.${String(cents % 100n).padStart(2, '0')}`;
}

// Division of non-negative integers, rounded half up.
function divideRounded(dividend, divisor) {
    return (dividend * 2n + divisor) / (divisor * 2n);
}

export default class extends Controller {
    static targets = ['status', 'dialog', 'calculation'];

    connect() {
        this.stopGridSync = listenForGridSaves(this.element, 'projects', () => this.element.dataset.projectRow, ({ field, savedRow }) => {
            if (field === 'estimatedMinutes' || field === 'estimatedBudget') {
                const counterpartSynced = this.syncLinkedEstimate(savedRow, field);
                // The slider and time label show the minutes, so they follow only synced minutes.
                if (field === 'estimatedMinutes' || counterpartSynced) this.syncEstimateDisplay(savedRow);
                return;
            }
            // The row summary shows the translated priority next to the synced select.
            if (field === 'priority') this.copyFromSavedRow(savedRow, '[data-project-priority-label]');
            if (field === 'deadline') this.copyFromSavedRow(savedRow, '[data-project-deadline-status]');
        });
        this.statusTargets.forEach(status => showStatus(status, status.textContent.trim()));
        const category = this.element.dataset.openCategory;
        if (category) this.dialogTargets.find(dialog => dialog.dataset.category === category)?.showModal();
    }

    copyFromSavedRow(savedRow, selector) {
        const savedElement = savedRow?.querySelector(selector);
        if (savedElement) this.element.querySelector(selector)?.replaceWith(savedElement.cloneNode(true));
    }

    disconnect() {
        this.stopGridSync();
        this.statusTargets.forEach(clearStatusTimer);
    }

    open(event) {
        this.dialogTargets.find(dialog => dialog.dataset.category === event.currentTarget.dataset.category)?.showModal();
    }

    close(event) {
        event.currentTarget.closest('dialog').close();
    }

    dismiss(event) {
        const dialog = event.currentTarget;
        if (event.target !== dialog) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
    }

    status(message, state) {
        this.statusTargets.forEach(status => showStatus(status, message, state));
    }

    // The hours slider edits the time; the budget follows it through the rate.
    updateEstimate(event) {
        this.setMinutes(String(Number(event.currentTarget.value) * 60), { moveSlider: false });
        this.field('estimateSource').value = 'estimatedMinutes';
        this.showBudgetForEstimate();
    }

    // A typed budget edits the time at once; the budget text itself is rewritten on change.
    updateFromBudget() {
        this.field('estimateSource').value = 'estimatedBudget';
        this.calculationTarget.textContent = '';
        const budgetText = this.field('estimatedBudget').value.trim();
        if (budgetText === '') {
            this.setMinutes('');
            return;
        }
        const budgetCents = toCents(budgetText);
        if (budgetCents === null) return; // The server reports the format error on save.
        const rateCents = this.rateCents();
        if (rateCents === null || rateCents === 0n) {
            const { withoutRate, zeroRate } = this.calculationTarget.dataset;
            if (budgetCents > 0n) this.calculationTarget.textContent = rateCents === null ? withoutRate : zeroRate;
            return;
        }
        this.setMinutes(String(divideRounded(budgetCents * 60n, rateCents)));
    }

    // After typing a budget, show the amount that follows from the rounded minutes.
    // A change without typing (e.g. a cleared field) leaves the input alone.
    showTypedBudgetForEstimate() {
        if (this.field('estimateSource').value === 'estimatedBudget') this.showBudgetForEstimate();
    }

    // Shows the budget that the server will store: always calculated from the whole minutes.
    showBudgetForEstimate() {
        const rateCents = this.rateCents();
        // Without a positive rate a typed budget cannot change the time; keep it for the server to judge.
        if (this.field('estimateSource').value === 'estimatedBudget' && (rateCents === null || rateCents === 0n)) return;
        const minutes = this.field('estimatedMinutes').value.trim();
        this.field('estimatedBudget').value = rateCents === null || !/^\d+$/.test(minutes)
            ? ''
            : formatCents(divideRounded(rateCents * BigInt(minutes), 60n));
    }

    // A new rate keeps the value the user edited last and recalculates the other one.
    linkAfterRateChange() {
        const selectedRate = this.field('rate').selectedOptions[0];
        const currencyLabel = this.element.querySelector('[data-project-budget-currency]');
        currencyLabel.textContent = selectedRate?.dataset.currency || currencyLabel.dataset.defaultCurrency;
        if (this.field('estimateSource').value === 'estimatedBudget') this.updateFromBudget();
        this.showBudgetForEstimate();
    }

    setMinutes(minutes, { moveSlider = true } = {}) {
        const estimatedMinutes = this.field('estimatedMinutes');
        estimatedMinutes.value = minutes;
        // Keeps the unsaved estimate when the terminal saves the same project.
        estimatedMinutes.setAttribute('data-grid-unsaved', '');
        const slider = this.element.querySelector('[data-testid="project-field-estimatedHours"]');
        if (moveSlider && slider) slider.value = String(minutes === '' ? 0 : Number(minutes) / 60);
        this.element.querySelector('[data-testid="project-estimated-time"]').textContent = minutes === ''
            ? '—'
            : `${Math.floor(Number(minutes) / 60)}h ${Number(minutes) % 60}m`;
    }

    rateCents() {
        const rate = this.field('rate');
        return rate.value ? toCents(rate.selectedOptions[0]?.dataset.value) : null;
    }

    field(name) {
        return this.element.querySelector(`[name="${name}"]`);
    }

    // A terminal save of time or budget also changed its counterpart on the server.
    syncLinkedEstimate(savedRow, field) {
        const counterpartName = field === 'estimatedMinutes' ? 'estimatedBudget' : 'estimatedMinutes';
        const counterpart = this.field(counterpartName);
        const savedCounterpart = savedRow?.querySelector(`[name="${counterpartName}"]`);
        if (!counterpart || !savedCounterpart || counterpart.value !== counterpart.defaultValue || counterpart.hasAttribute('data-grid-unsaved')) return false;
        counterpart.defaultValue = savedCounterpart.value;
        counterpart.value = savedCounterpart.value;

        return true;
    }

    // The hidden minutes input is already synced; the slider and its label follow the saved server row.
    syncEstimateDisplay(savedRow) {
        const savedSlider = savedRow?.querySelector('[data-testid="project-field-estimatedHours"]');
        const slider = this.element.querySelector('[data-testid="project-field-estimatedHours"]');
        if (savedSlider && slider) {
            slider.defaultValue = savedSlider.defaultValue;
            slider.value = savedSlider.value;
        }
        const savedLabel = savedRow?.querySelector('[data-testid="project-estimated-time"]');
        const label = this.element.querySelector('[data-testid="project-estimated-time"]');
        if (savedLabel && label) label.textContent = savedLabel.textContent;
    }

    // The button makes the time the edited value again and shows the budget calculated from it.
    calculateBudget() {
        const minutes = this.field('estimatedMinutes').value.trim();
        if (this.rateCents() === null || !/^\d+$/.test(minutes)) {
            this.calculationTarget.textContent = this.element.dataset.calculateError;
            return;
        }
        this.field('estimateSource').value = 'estimatedMinutes';
        this.showBudgetForEstimate();
        this.calculationTarget.textContent = this.calculationTarget.dataset.calculated.replace('%amount%', this.field('estimatedBudget').value);
    }

    async save(event) {
        event.preventDefault();
        if (this.saving) return;
        const form = event.currentTarget;
        const invalid = [...form.elements].find(field => field.willValidate && !field.validity.valid);
        if (invalid) {
            const dialog = invalid.closest('dialog');
            this.dialogTargets.filter(open => open.open && open !== dialog).forEach(open => open.close());
            if (dialog && !dialog.open) dialog.showModal();
            invalid.reportValidity();
            return;
        }
        this.saving = true;
        const buttons = [...this.element.querySelectorAll('button')];
        buttons.forEach(button => { button.disabled = true; });
        this.status(this.element.dataset.saving, 'saving');
        try {
            const response = await fetch(form.getAttribute('action'), {
                method: 'POST',
                headers: { Accept: 'text/html, application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });
            if (response.redirected) throw new Error(this.element.dataset.expired);
            if (!response.ok) {
                const result = await response.json();
                throw new Error(result.error || this.element.dataset.error);
            }
            const document = new DOMParser().parseFromString(await response.text(), 'text/html');
            const panel = document.querySelector('[data-controller="project-form"]');
            if (!panel) throw new Error(this.element.dataset.error);
            const openDialog = this.dialogTargets.find(dialog => dialog.open);
            if (openDialog) {
                panel.dataset.openCategory = openDialog.dataset.category;
                openDialog.close();
            }
            this.element.replaceWith(panel);
        } catch (error) {
            this.status(error.message || this.element.dataset.error, 'error');
        } finally {
            this.saving = false;
            buttons.forEach(button => { button.disabled = false; });
        }
    }
}
