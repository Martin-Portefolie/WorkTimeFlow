import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['drawer', 'toggle', 'modifier', 'shortcutModifier', 'expand', 'content', 'header'];

    connect() {
        const platform = navigator.userAgentData?.platform || navigator.platform;
        const isMac = /^Mac/i.test(platform);
        this.modifierTarget.textContent = isMac ? 'CMD' : 'CTRL';
        this.shortcutModifierTarget.textContent = isMac ? '⌘' : 'Ctrl';
        this.syncLayout();
    }

    revealPanel() {
        if (!this.drawerTarget.hidden) this.hideDrawer();
    }

    toggle() {
        if (this.drawerTarget.hidden) this.open();
        else this.close();
    }

    open() {
        this.drawerTarget.hidden = false;
        this.syncLayout();
        this.drawerTarget.querySelector('input').focus({ preventScroll: true });
    }

    close(event) {
        event?.preventDefault();
        this.hideDrawer();
        this.toggleTarget.focus({ preventScroll: true });
    }

    hideDrawer() {
        if (this.isFullscreen) this.expandTarget.click();
        this.drawerTarget.hidden = true;
        this.syncLayout();
    }

    shortcut(event) {
        if (event.defaultPrevented || event.isComposing || document.querySelector('dialog[open]')) return;
        if ((event.ctrlKey || event.metaKey) && !event.altKey && !event.shiftKey && event.key === '.') {
            event.preventDefault();
            this.open();
        } else if (event.key === 'Escape' && !this.drawerTarget.hidden) {
            this.close(event);
        }
    }

    get isFullscreen() {
        return this.drawerTarget.classList.contains('terminal-fullscreen');
    }

    syncLayout() {
        const open = !this.drawerTarget.hidden;
        this.toggleTarget.setAttribute('aria-expanded', String(open));
        this.headerTarget.inert = this.isFullscreen;
        this.toggleTarget.hidden = open;
        this.contentTarget.inert = this.isFullscreen;
    }
}
