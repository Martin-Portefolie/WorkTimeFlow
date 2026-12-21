import { Controller } from '@hotwired/stimulus';
import { showStatus, clearStatusTimer } from '../lib/form_status.js';
import { listenForGridSaves } from '../lib/grid_sync.js';

export default class extends Controller {
    static targets = ['status', 'dialog', 'calculation'];

    connect() {
        this.stopGridSync = listenForGridSaves(this.element, 'projects', () => this.element.dataset.projectRow, ({ field, savedRow }) => {
            if (field === 'estimatedMinutes') {
                this.syncEstimateDisplay(savedRow);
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

    updateEstimate(event) {
        const hours = Number(event.currentTarget.value);
        const estimatedMinutes = this.element.querySelector('[name="estimatedMinutes"]');
        estimatedMinutes.value = String(hours * 60);
        // Keeps the unsaved slider value when the terminal saves the same project.
        estimatedMinutes.setAttribute('data-grid-unsaved', '');
        this.element.querySelector('[data-testid="project-estimated-time"]').textContent = `${hours}h 0m`;
        this.updateBudgetFromEstimate();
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

    updateBudgetFromEstimate() {
        const rate = this.element.querySelector('[name="rate"]');
        const minutes = this.element.querySelector('[name="estimatedMinutes"]').value;
        if (rate.value && minutes !== '') this.calculateBudget();
    }

    calculateBudget() {
        const rate = this.element.querySelector('[name="rate"]');
        const minutes = this.element.querySelector('[name="estimatedMinutes"]').value.trim();
        const amount = rate.selectedOptions[0]?.dataset.value;
        if (!amount || !/^\d+$/.test(minutes)) {
            this.calculationTarget.textContent = this.element.dataset.calculateError;
            return;
        }
        const budget = (Number(amount) * Number(minutes) / 60).toFixed(2);
        this.element.querySelector('[name="estimatedBudget"]').value = budget;
        this.calculationTarget.textContent = this.calculationTarget.dataset.calculated.replace('%amount%', budget);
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
