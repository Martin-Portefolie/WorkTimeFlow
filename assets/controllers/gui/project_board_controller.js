import { Controller } from '@hotwired/stimulus';
import { showStatus } from '../../lib/form_status.js';

export default class extends Controller {
    static targets = ['project', 'board', 'card', 'empty', 'message', 'mine', 'creationProject', 'dialog', 'backlog', 'columnCount'];

    connect() {
        this.cards = new Map(this.cardTargets.map(card => [card.dataset.todoId, card]));
        this.unplaced = this.boardTarget.querySelector('[data-unplaced]');
        for (const card of this.unplaced.querySelectorAll('[data-todo-id]')) {
            this.placeCard(card, this.memberField(card, card.dataset.ownerId));
        }
        this.selectProject();
        this.timer = setInterval(() => this.refresh(), 5000);
    }

    disconnect() {
        clearInterval(this.timer);
        this.pendingRead?.abort();
    }

    selectProject() {
        const projectId = this.projectTarget.value;
        this.boardTarget.hidden = false;
        this.boardTarget.toggleAttribute('data-filtered', Boolean(projectId));
        this.selectedMember = null;
        for (const team of this.boardTarget.querySelectorAll('[data-team-project]')) {
            team.hidden = Boolean(projectId) && team.dataset.teamProject !== projectId;
        }
        this.messageTarget.textContent = '';
        this.filterCards();
    }

    filterCards() {
        const projectId = this.projectTarget.value;
        for (const card of this.cards.values()) {
            card.hidden = Boolean(projectId) && card.dataset.projectId !== projectId;
        }
        for (const empty of this.emptyTargets) {
            empty.hidden = Boolean(empty.parentElement.querySelector('[data-project-id]:not([hidden])'));
        }
        for (const count of this.columnCountTargets) {
            const column = count.closest('[data-status]');
            count.textContent = column.querySelectorAll('[data-todo-id]:not([hidden])').length;
        }
        this.unplaced.hidden = !this.unplaced.querySelector('[data-todo-id]:not([hidden])');
        // Include active work in every project, even when the board is filtered.
        const activeCount = this.boardTarget.querySelectorAll('[data-mine] [data-todo-id]').length;
        this.dispatch('count', { detail: { activeCount } });
        this.showMembers();
    }

    toggleMember(event) {
        const id = event.currentTarget.getAttribute('aria-controls');
        this.selectedMember = this.selectedMember === id ? null : id;
        this.showMembers();
    }

    toggleTeam(event) {
        const button = event.currentTarget;
        const expand = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', String(expand));
        button.querySelector('[data-expand]').hidden = expand;
        button.querySelector('[data-collapse]').hidden = !expand;
        this.selectedMember = null;
        this.showMembers();
    }

    showMembers() {
        for (const member of this.boardTarget.querySelectorAll('[data-member]')) {
            const team = member.closest('[data-team-project]');
            if (team.hidden) continue;
            const expanded = team.querySelector('[aria-expanded]').getAttribute('aria-expanded') === 'true';
            const visible = this.selectedMember ? member.id === this.selectedMember : member.querySelector('[data-todo-id]');
            member.hidden = !expanded && !visible;
        }
        for (const avatar of this.boardTarget.querySelectorAll('[aria-pressed]')) {
            avatar.setAttribute('aria-pressed', String(avatar.getAttribute('aria-controls') === this.selectedMember));
        }
    }

    openForm() {
        const dialog = this.dialogTarget;
        this.creationProjectTarget.value = this.projectTarget.value;
        dialog.querySelector('[data-create-error]').textContent = '';
        const fields = dialog.querySelector('template').content.cloneNode(true);
        dialog.querySelector('[data-create-fields]').replaceChildren(fields);
        dialog.showModal();
        if (this.creationProjectTarget.value) dialog.querySelector('input[type="text"]').focus();
        else this.creationProjectTarget.focus();
    }

    cancelCreate(event) {
        event.preventDefault();
        if (!this.creating) this.dialogTarget.close();
    }

    async createTodo(event) {
        event.preventDefault();
        if (this.creating) return;
        const form = event.currentTarget;
        const data = new FormData(form);
        const error = this.dialogTarget.querySelector('[data-create-error]');
        error.textContent = '';
        this.creating = true;
        const submit = form.querySelector('button[type="submit"]');
        submit.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST', body: data, headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
            });
            const result = new DOMParser().parseFromString(await response.text(), 'text/html');
            const invalid = result.querySelector('form[data-testid="board-create-todo"]');
            if (response.status === 422 && invalid) {
                form.replaceWith(invalid);
                invalid.querySelector('input:not([type="hidden"])')?.focus();
                return;
            }
            if (response.status !== 201) throw new Error('Todo creation failed');
            this.insertTodo(result);
        } catch {
            error.textContent = error.dataset.error;
        } finally {
            this.creating = false;
            submit.disabled = false;
        }
    }

    insertTodo(result) {
        const card = result.querySelector('[data-todo-id]');
        const backlog = this.backlogTarget;
        backlog.closest('details').open = true;
        backlog.prepend(card);
        backlog.scrollTop = 0;
        this.cards.set(card.dataset.todoId, card);
        if (this.projectTarget.value && this.projectTarget.value !== card.dataset.projectId) {
            this.projectTarget.value = card.dataset.projectId;
            this.selectProject();
        } else {
            this.filterCards();
        }
        this.dialogTarget.close();
        const feedback = this.element.querySelector('[data-created]');
        showStatus(feedback, feedback.dataset.success);
    }

    // Only poll while a board is visible. A late read must never undo a local move.
    async refresh() {
        if (document.hidden || this.pendingRead || this.saving || this.dragged) return;
        if (!this.boardTarget.getClientRects().length) return;
        const request = new AbortController();
        this.pendingRead = request;
        try {
            const response = await fetch(this.element.dataset.stateUrl, {
                signal: request.signal, cache: 'no-store', headers: { Accept: 'application/json' },
            });
            if (!response.ok || response.redirected) return;
            const states = await response.json();
            if (request.signal.aborted || this.dragged) return;
            let changed = false;
            for (const state of states) {
                const card = this.cards.get(String(state.id));
                if (!card || card.dataset.state === state.status && card.dataset.ownerId === String(state.ownerId ?? '')) continue;
                this.syncCard(card, state);
                changed = true;
            }
            if (changed) this.filterCards();
        } catch (error) {
            if (!request.signal.aborted) console.warn('Todo refresh failed', error);
        } finally {
            this.pendingRead = null;
        }
    }

    start(event) {
        this.dragged = event.currentTarget;
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', this.dragged.dataset.todoId);
    }

    over(event) {
        if (!this.dragged) return;
        const status = event.currentTarget.dataset.status;
        const option = this.dragged.querySelector(`[data-move] option[value="${status}"]`);
        if (!option || option.disabled) {
            this.clearHighlight();
            return;
        }
        event.preventDefault();
        if (this.highlight === event.currentTarget) return;
        this.clearHighlight();
        this.highlight = event.currentTarget;
        this.highlight.classList.add('ring-2', 'ring-emerald-500');
    }

    clearHighlight() {
        this.highlight?.classList.remove('ring-2', 'ring-emerald-500');
        this.highlight = null;
    }

    end() {
        this.clearHighlight();
        this.dragged = null;
    }

    drop(event) {
        if (!this.dragged) return;
        event.preventDefault();
        this.move(this.dragged, event.currentTarget.dataset.status);
        this.end();
    }

    change(event) {
        const select = event.currentTarget;
        this.move(select.closest('[data-todo-id]'), select.value, true);
    }

    claim(event) {
        this.move(event.currentTarget.closest('[data-todo-id]'), 'in progress', true);
    }

    async move(card, status, restoreFocus = false) {
        const select = card.querySelector('[data-move]');
        const previous = card.closest('[data-status]').dataset.status;
        if (this.saving || select.disabled) {
            select.value = previous;
            return;
        }
        this.pendingRead?.abort();
        this.saving = true;
        select.disabled = true;
        this.messageTarget.textContent = '';
        try {
            const response = await fetch(card.dataset.url, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                body: new URLSearchParams({ status, _token: card.dataset.token }),
            });
            const result = await response.json();
            if (!response.ok || result.column !== status) {
                const messages = this.messageTarget.dataset;
                const errors = { backlog_time: messages.backlogError, already_taken: messages.takenError, invalid_move: messages.invalidMove };
                this.messageTarget.textContent = errors[result.error] ?? messages.error;
                select.value = previous;
                return;
            }
            this.syncCard(card, result);
            const details = card.closest('details');
            if (details) details.open = true;
            this.filterCards();
            // The user may already have opened Time registration while the move was saving.
            this.dispatch('moved');
        } catch {
            select.value = previous;
            this.messageTarget.textContent = this.messageTarget.dataset.error;
        } finally {
            this.saving = false;
            select.disabled = !card.draggable;
            if (restoreFocus && !card.hidden) select.focus();
        }
    }

    memberField(card, userId) {
        if (String(userId) === this.mineTarget.dataset.mine) return this.mineTarget;
        return document.getElementById(`project-${card.dataset.projectId}-member-${userId}`) ?? this.unplaced;
    }

    placeCard(card, column) {
        if (column.contains(card)) return;
        column.querySelector('[data-gui--project-board-target="empty"]').before(card);
    }

    syncCard(card, state) {
        const column = state.column === 'in progress' || state.column === 'team'
            ? this.memberField(card, state.ownerId)
            : this.boardTarget.querySelector(`[data-status="${state.column}"]`);
        this.placeCard(card, column);
        card.dataset.state = state.status;
        card.dataset.ownerId = state.ownerId ?? '';
        card.draggable = !state.locked;
        const select = card.querySelector('[data-move]');
        for (const option of select.options) {
            option.disabled = !state.destinations.includes(option.value);
        }
        select.value = state.column;
        select.disabled = state.locked;
        card.querySelector('[data-time]').hidden = state.column === 'backlog';
        card.querySelector('[data-log-time]').hidden = state.column !== 'in progress' || !state.mine;
        card.querySelector('[data-claim]').hidden = !state.destinations.includes('in progress');
        this.showOwner(card, state);

    }

    showOwner(card, state) {
        card.querySelector('[data-owner]').textContent = state.assignee ?? this.element.dataset.unassigned;
        card.querySelector('[data-reviewing]').hidden = state.status !== 'reviewing';
        card.querySelector('[data-preparing]').hidden = state.status !== 'preparing';
        card.querySelector('[data-paused]').hidden = state.status !== 'paused';
    }
}
