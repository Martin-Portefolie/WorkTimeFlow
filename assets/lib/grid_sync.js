// Keeps an open GUI row in sync with cells saved from the terminal table.
// Fields with unsaved GUI changes are left untouched. Hidden inputs cannot detect
// that themselves, so the GUI control that changes them sets data-grid-unsaved.
export function listenForGridSaves(rowElement, resource, rowId, onSynced = () => {}) {
    const onGridSaved = event => {
        const { resource: savedResource, id, field, value } = event.detail || {};
        if (savedResource !== resource || String(id) !== String(rowId())) return;
        const input = rowElement.querySelector(`[name="${field}"]`);
        if (input && input.value === savedValueOf(input) && !input.hasAttribute('data-grid-unsaved')) {
            markAsSaved(input, value);
            input.value = value;
            onSynced(event.detail);
        }
    };
    document.addEventListener('wtf:grid:saved', onGridSaved);

    return () => document.removeEventListener('wtf:grid:saved', onGridSaved);
}

// A select has no defaultValue; its saved value is the option rendered as selected.
function savedValueOf(input) {
    if (!(input instanceof HTMLSelectElement)) return input.defaultValue;
    const savedOption = [...input.options].find(option => option.defaultSelected) ?? input.options[0];

    return savedOption?.value ?? '';
}

function markAsSaved(input, value) {
    if (!(input instanceof HTMLSelectElement)) {
        input.defaultValue = value;
        return;
    }
    for (const option of input.options) option.defaultSelected = option.value === value;
}
