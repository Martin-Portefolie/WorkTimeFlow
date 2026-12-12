import { Controller } from '@hotwired/stimulus';
import { TerminalTableNavigation } from '../../lib/terminal_table_navigation.js';

const ALIASES = {
    // Users
    'u.l':  'users:list',
    'u.s':  'users:show',
    'u.a':  'users:add',
    'u.u':  'users:update',
    'u.fp': 'users:forgot-password',
    'u.off':'users:deactivate',
    'u.on': 'users:activate',
    'u.del':'users:delete',

    // Clients
    'c.l':  'clients:list',
    'c.s':  'clients:show',
    'c.a':  'clients:add',
    'c.u':  'clients:update',
    'c.del':'clients:delete',

    // Company
    'co.s':  'company:show',
    'co.n':  'company:set-name',

    // Rates
    'r.l':   'rates:list',
    'r.a':   'rates:add',
    'r.u':   'rates:update',
    'r.del': 'rates:delete',

    // Teams
    't.l':  'teams:list',
    't.s':  'teams:show',
    't.a':  'teams:add',
    't.u':  'teams:update',
    't.del':'teams:delete',
    't.au': 'teams:add-user',
    't.ru': 'teams:remove-user',

    // Projects
    'p.l':  'projects:list',
    'p.s':  'projects:show',
    'p.a':  'projects:add',
    'p.u':  'projects:update',
    'p.del':'projects:delete',

    // Todos
    'todo.l': 'todos:list',
    'todo.s': 'todos:show',
    'timelog.l': 'timelogs:list',
    'timelog.s': 'timelogs:show',
    'timelog.a': 'timelogs:add',
    'timelog.u': 'timelogs:update',
    'timelog.del': 'timelogs:delete',
};



export default class extends Controller {
    static targets = ['input', 'output', 'suggestions', 'palette', 'paletteInput', 'paletteList'];
    static values = { runUrl: String, allowlist: Array };
    awaiting = false; // when true, bypass allowlist (wizard step)
    connect() {
        this.tableNavigation = new TerminalTableNavigation(this.outputTarget, this.inputTarget, async command => {
            // Never feed a page command into an open wizard step.
            if (this.awaiting) return false;
            this.inputTarget.value = command;
            await this.submit();
            return true;
        });
        // Identify user (prefix selector matches your "$email" span)
        const userText = document.querySelector('span.text-emerald-400')?.textContent || '$guest';
        this.userId = userText.replace(/^\$/, ''); // strip '$'
        // Derive role scope from allowlist (admin vs profile)
        const scope = (this.allowlistValue || []).includes('users:list') ? 'admin' : 'profile';

        // Per-user + per-scope history
        this.history = new HistoryStore(`wtf:terminal:history:${this.userId}:${scope}`, 50);
        this.historyIndex = null; // null => not navigating

        this.onExternalRun = this.externalRun.bind(this);

        document.addEventListener(
            'wtf:terminal:run',
            this.onExternalRun
        );
    }

    scrollToBottom() {
        try { this.outputTarget.scrollTop = this.outputTarget.scrollHeight; } catch {}
    }

    /* ========== UI helpers ========== */
    focusTile() {
        this.inputTarget.focus();
        const inputValue = this.inputTarget.value;
        this.inputTarget.value = '';
        this.inputTarget.value = inputValue;
    }
    blurTile() {
        if (document.activeElement === this.inputTarget) this.inputTarget.blur();
    }

    /* ========== Submit (supports "cmd1; cmd2" etc.) ========== */
  async submit(event) {
        event?.preventDefault();
              // Don't trim yet; blank lines are meaningful during wizard (Enter = null)
                  const raw = (this.inputTarget.value || '');
                  const isAwait = this.awaiting === true;

                  // If not awaiting and empty after trim, ignore
                      if (!isAwait && raw.trim() === '') return;

                  // Only store in history when it's a real command (not wizard answer)
                      if (!isAwait) {
                 this.history.push(raw.trim());
                    this.historyIndex = null;
                  }

                  // When awaiting, treat the whole line as one payload (no splitting on ';')
                      const commands = isAwait
                ? [raw] // allow blanks and semicolons verbatim during wizard
                    : raw.split(';').map(commandText => commandText.trim()).filter(Boolean);
        for (const command of commands) {
            if (!isAwait && this.runLocalCommand(command)) continue;
            // client-only clear
            if (['clear','cls'].includes(command.toLowerCase())) {
                this.clearOutput();
                continue;
            }

                      // While awaiting a wizard step: bypass aliasing & allowlist entirely
                          let firstToken = command;
                   let canonical  = command;
                      if (!isAwait) {
                            // ---- alias normalization BEFORE allowlist check ----
                                firstToken = (command.split(/\s+/)[0] || '');
                            canonical  = ALIASES[firstToken] || firstToken;
                            // Role-aware client filter; server still enforces
                                if (this.allowlistValue && !this.allowlistValue.includes(canonical)) {
                                  const message = document.createElement('div');
                                  message.className = 'term-hint text-xs text-red-400';
                                  message.textContent = `> ${command}: ${firstToken} is not viable`;
                                  this.outputTarget.append(message);
                                  this.scrollToBottom();
                                  continue;
                                }
                          }

            // Echo then POST (you can send `command` as-is; server also normalizes)
            const pending = document.createElement('div');
            pending.textContent = `> ${command}`;
            this.outputTarget.append(pending);
            this.scrollToBottom();

            try {
                const form = new FormData();
                form.append('input', command);
                const response = await fetch(this.runUrlValue, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: form
                });
                const html = await response.text();
                const wrapper = document.createElement('div');
                wrapper.innerHTML = html;
                const lineElement = wrapper.firstElementChild || wrapper;
                pending.replaceWith(lineElement);
                if (lineElement.querySelector('table')) {
                    const outputBounds = this.outputTarget.getBoundingClientRect();
                    this.outputTarget.scrollTop += lineElement.getBoundingClientRect().top - outputBounds.top - this.outputTarget.clientTop;
                } else {
                    this.scrollToBottom();
                }
                // Update awaiting flag for next input (wizard mode)
                if (lineElement && lineElement.getAttribute) {
                    this.awaiting = lineElement.getAttribute('data-await') === '1';

                    const ratesTemplate = lineElement.querySelector('template[data-company-rates-html]');
                    const ratesPanel = document.getElementById('company_rates');
                    if (ratesPanel && ratesTemplate?.content.firstElementChild) {
                        ratesPanel.replaceWith(ratesTemplate.content.firstElementChild.cloneNode(true));
                    }

                    if (lineElement.hasAttribute('data-company-name')) {
                        document.dispatchEvent(new CustomEvent('wtf:company:updated', {
                            detail: { name: lineElement.getAttribute('data-company-name') },
                        }));
                    }

                    const active = lineElement.getAttribute('data-gui-active');
                    const view = lineElement.getAttribute('data-gui-view');

                    const guiTemplate = lineElement.querySelector(
                        'template[data-gui-html]'
                    );

                    if (active && view) {
                        document.dispatchEvent(
                            new CustomEvent('wtf:gui:update', {
                                detail: {
                                    active,
                                    view,
                                    html: guiTemplate
                                        ? guiTemplate.innerHTML
                                        : null,
                                },
                            }),
                        );
                    }
                } else {
                    this.awaiting = false;
                }

            } catch (error) {
                pending.textContent = `Error: ${error.message}`;
            }
        }

        this.inputTarget.value = '';
        this.inputTarget.focus();
        if (this.focusGridAfterSubmit) {
            document.querySelector('[data-grid-active="true"]')?.focus();
            this.focusGridAfterSubmit = false;
        }
    }

    runLocalCommand(command) {
        const normalized = command.trim().toLowerCase();
        if (['terminal fullscreen', 'terminal restore'].includes(normalized)) {
            this.setFullscreen(normalized === 'terminal fullscreen');
            return true;
        }
        if (['grid on', 'grid off'].includes(normalized)) {
            if (this.tableNavigation.rows.length) {
                this.tableNavigation.setEnabled(normalized === 'grid on');
                this.focusGridAfterSubmit = normalized === 'grid on';
                return true;
            }
            const detail = { enabled: normalized === 'grid on', handled: false };
            document.dispatchEvent(new CustomEvent('wtf:grid:mode', { detail }));
            if (!detail.handled) {
                const message = document.createElement('p');
                message.textContent = this.element.dataset.gridUnavailable;
                this.outputTarget.append(message);
            }
            this.focusGridAfterSubmit = detail.handled && detail.enabled;
            return true;
        }
        return false;
    }

    toggleFullscreen() {
        this.setFullscreen(!this.element.classList.contains('terminal-fullscreen'));
    }

    setFullscreen(enabled) {
        this.element.classList.toggle('terminal-fullscreen', enabled);
        const button = this.element.querySelector('[data-testid="terminal-fullscreen-toggle"]');
        if (button) {
            const label = enabled ? button.dataset.restoreLabel : button.dataset.expandLabel;
            button.setAttribute('aria-pressed', String(enabled));
            button.setAttribute('aria-label', label);
            button.setAttribute('title', label);
            button.querySelector('[data-terminal-expand-icon]').hidden = enabled;
            button.querySelector('[data-terminal-close-icon]').hidden = !enabled;
        }
    }

    externalRun(event) {
        const command = event.detail?.command;

        if (!command) {
            return;
        }

        this.inputTarget.value = command;

        this.submit();
    }

    /* ========== Keyboard (window) ========== */
    hotkeys(event) {
        this.tableNavigation.keydown(event);
        if (event.defaultPrevented) return;
        const key = event.key.toLowerCase();
        const isCommandKey = event.metaKey || event.ctrlKey;
        const isShift = event.shiftKey;
        const isAlt = event.altKey;
        const isFocused = document.activeElement === this.inputTarget;

        // --- Focus terminal: ⌘/Ctrl + . ---
        if (isCommandKey && !isShift && !isAlt && key === '.') {
            event.preventDefault();
            this.focusTile();
            return;
        }

        // --- Command palette: ⌘/Ctrl + \ ---
        if (isCommandKey && !isShift && !isAlt && key === '\\') {
            event.preventDefault();
            this.openPalette();
            return;
        }

        // --- Clear output: ⌘/Ctrl + Shift + L ---
        if (isCommandKey && isShift && !isAlt && key === 'l') {
            event.preventDefault();
            this.clearOutput();
            this.inputTarget.focus();
            return;
        }

        // --- When input is focused, support history + escape ---
        if (isFocused && !isCommandKey && !isAlt) {

            // Only history navigation when caret is at start/end
            const start = this.inputTarget.selectionStart;
            const end = this.inputTarget.selectionEnd;
            const inputLength = this.inputTarget.value.length;

            if (event.key === 'ArrowUp') {
                event.preventDefault();
                this.showHistoryPrevious();
                return;
            }

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                this.showHistoryNext();
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                this.blurTile();
                return;
            }
        }
    }



    onEsc(event) {
        event.preventDefault();
        this.blurTile();
    }

    focused() {
        this.element.classList.add('ring-1', 'ring-emerald-500/40');
    }
    blurred() {
        this.element.classList.remove('ring-1', 'ring-emerald-500/40');
    }

    /* ========== History navigation (↑/↓) ========== */
    showHistoryPrevious() {
        const items = this.history.last(10);
        if (items.length === 0) return;

        if (this.historyIndex === null) {
            this.historyIndex = items.length - 1; // start at latest
        } else if (this.historyIndex > 0) {
            this.historyIndex -= 1;
        }
        this.inputTarget.value = items[this.historyIndex];
        this.moveCaretToEnd();
    }

    showHistoryNext() {
        const items = this.history.last(10);
        if (items.length === 0) return;

        if (this.historyIndex === null) {
            // nothing selected; keep as is
            return;
        } else if (this.historyIndex < items.length - 1) {
            this.historyIndex += 1;
            this.inputTarget.value = items[this.historyIndex];
        } else {
            // past the end -> clear selection
            this.historyIndex = null;
            this.inputTarget.value = '';
        }
        this.moveCaretToEnd();
    }

    moveCaretToEnd() {
        const inputValue = this.inputTarget.value;
        this.inputTarget.value = '';
        this.inputTarget.value = inputValue;
    }

    /* ========== Command palette (Cmd/Ctrl + K) ========== */
    openPalette() {
        if (!this.hasPaletteTarget) return;
        this.paletteTarget.classList.remove('hidden');
        // Build dataset: mix last 10 history and allowlist (unique)
        const recent = this.history.last(10);
        const allowed = (this.allowlistValue || []).slice();
        const merged = [...new Set([...recent.map(commandText => commandText.split(/\s+/)[0]), ...allowed])]; // command names

        this.paletteItems = merged.map(name => ({ name })); // simple structure
        this.renderPaletteList(this.paletteItems);
        // Focus input
        if (this.hasPaletteInputTarget) {
            this.paletteInputTarget.value = '';
            this.paletteInputTarget.focus();
        }

        this.paletteIndex = 0;
        this.highlightPaletteItem();

    }

    paletteKeydown(event) {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            this.movePaletteSelection(1);
            return;
        }

        if (event.key === 'ArrowUp') {
            event.preventDefault();
            this.movePaletteSelection(-1);
            return;
        }

        if (event.key === 'Enter') {
            event.preventDefault();
            this.pickSelectedPalette();
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            this.closePalette();
        }
    }

    movePaletteSelection(delta) {
        const buttons = [...this.paletteListTarget.querySelectorAll('button[data-cmd]')];
        if (buttons.length === 0) return;

        this.paletteIndex = (this.paletteIndex + delta + buttons.length) % buttons.length;
        this.highlightPaletteItem();
    }

    highlightPaletteItem() {
        const buttons = [...this.paletteListTarget.querySelectorAll('button[data-cmd]')];

        buttons.forEach((button, index) => {
            button.classList.toggle('bg-zinc-800', index === this.paletteIndex);
        });
    }

    pickSelectedPalette() {
        const buttons = [...this.paletteListTarget.querySelectorAll('button[data-cmd]')];
        const selected = buttons[this.paletteIndex];

        if (!selected) return;

        this.insertCommand(selected.dataset.cmd);
        this.closePalette();
    }

    closePalette() {
        if (this.hasPaletteTarget) this.paletteTarget.classList.add('hidden');
    }

    filterPalette() {
        const searchTerm = (this.paletteInputTarget.value || '').toLowerCase().trim();
        if (!searchTerm) {
            this.renderPaletteList(this.paletteItems);
            return;
        }
        const filtered = this.paletteItems.filter(paletteItem => paletteItem.name.toLowerCase().includes(searchTerm));
        this.renderPaletteList(filtered);
    }

    pickFirstPalette() {
        const firstButton = this.paletteListTarget.querySelector('button[data-cmd]');
        if (!firstButton) return;
        const command = firstButton.getAttribute('data-cmd');
        this.insertCommand(command);
        this.closePalette();
    }

    renderPaletteList(items) {
        if (!this.hasPaletteListTarget) return;
        this.paletteListTarget.innerHTML = '';
        if (items.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'px-3 py-3 text-zinc-400';
            empty.textContent = 'No matches.';
            this.paletteListTarget.appendChild(empty);
            return;
        }
        for (const paletteItem of items) {
            const row = document.createElement('button');
            row.type = 'button';
            row.className = 'w-full text-left px-3 py-2 hover:bg-zinc-900 text-zinc-200 border-b border-zinc-800';
            row.dataset.cmd = paletteItem.name;
            row.textContent = paletteItem.name;
            row.addEventListener('click', () => {
                this.insertCommand(paletteItem.name);
                this.closePalette();
            });
            this.paletteListTarget.appendChild(row);
        }
    }

    insertCommand(command) {
        const existing = (this.inputTarget.value || '').trim();
        this.inputTarget.value = existing ? `${existing}; ${command}` : command;
        this.focusTile();
    }

    /* ========== Utilities ========== */
    clearOutput() {
        // Wipe the log
        this.outputTarget.innerHTML = '';

        // Add the temporary hint
        const hint = document.createElement('div');
        hint.className = 'term-hint text-xs text-zinc-500 opacity-100 transition-opacity duration-500';
        hint.textContent = 'Cleared. Type "help" for commands.';
        this.outputTarget.append(hint);

        // If a previous timer exists, cancel it
        if (this.clearHintTimeoutId) {
            clearTimeout(this.clearHintTimeoutId);
            this.clearHintTimeoutId = null;
        }

        // After 5 seconds, fade out
        this.clearHintTimeoutId = setTimeout(() => {
            hint.classList.add('opacity-0'); // triggers Tailwind fade-out transition

            // Fully remove after the fade completes (≈ 500ms)
            setTimeout(() => {
                if (hint.isConnected) hint.remove();
                this.clearHintTimeoutId = null;
            }, 600);
        }, 5000);
    }

    disconnect() {
        this.tableNavigation.disconnect();
        document.removeEventListener(
            'wtf:terminal:run',
            this.onExternalRun
        );
    }

}

/* ===============================
 * HistoryStore (localStorage)
 * - Keeps at most `capacity` entries
 * - Dedup consecutive duplicates
 * - last(count): newest -> oldest slice
 * ============================= */
class HistoryStore {
    constructor(key, capacity = 50) {
        this.key = key;
        this.capacity = capacity;
        this.entries = this._load();
    }
    push(command) {
        command = (command || '').trim();
        if (!command) return;
        // Skip if identical to the last stored command
        if (this.entries.length && this.entries[this.entries.length - 1] === command) return;
        this.entries.push(command);
        if (this.entries.length > this.capacity) this.entries = this.entries.slice(-this.capacity);
        this._save();
    }
    last(count = 10) {
        return this.entries.slice(-count);
    }
    _load() {
        try {
            const raw = localStorage.getItem(this.key);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch { return []; }
    }
    _save() {
        try { localStorage.setItem(this.key, JSON.stringify(this.entries)); } catch {}
    }
}
