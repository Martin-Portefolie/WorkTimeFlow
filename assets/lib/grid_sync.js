// Keeps an open GUI row in sync with cells saved from the terminal table.
// Fields with unsaved GUI changes are left untouched. Hidden inputs cannot detect
// that themselves, so the GUI control that changes them sets data-grid-unsaved.
export function listenForGridSaves(rowElement, resource, rowId, onSynced = () => {}) {
    const onGridSaved = event => {
        const { resource: savedResource, id, field, value } = event.detail || {};
        if (savedResource !== resource || String(id) !== String(rowId())) return;
        const input = rowElement.querySelector(`[name="${field}"]`);
        if (input && input.value === input.defaultValue && !input.hasAttribute('data-grid-unsaved')) {
            input.value = value;
            input.defaultValue = value;
            onSynced(event.detail);
        }
    };
    document.addEventListener('wtf:grid:saved', onGridSaved);

    return () => document.removeEventListener('wtf:grid:saved', onGridSaved);
}
