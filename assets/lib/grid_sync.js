// Keeps an open GUI row in sync with cells saved from the terminal table.
// Fields with unsaved GUI changes are left untouched.
export function listenForGridSaves(rowElement, resource, rowId) {
    const onGridSaved = event => {
        const { resource: savedResource, id, field, value } = event.detail || {};
        if (savedResource !== resource || String(id) !== String(rowId())) return;
        const input = rowElement.querySelector(`[name="${field}"]`);
        if (input && input.value === input.defaultValue) {
            input.value = value;
            input.defaultValue = value;
        }
    };
    document.addEventListener('wtf:grid:saved', onGridSaved);

    return () => document.removeEventListener('wtf:grid:saved', onGridSaved);
}
