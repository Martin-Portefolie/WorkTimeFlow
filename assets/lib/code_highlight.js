import { Extension } from '@tiptap/core';
import { Plugin } from '@tiptap/pm/state';
import { Decoration, DecorationSet } from '@tiptap/pm/view';
import Prism from 'prismjs';

// Keep highlighting out of the saved HTML and preserve the cursor while typing.
function highlight(documentNode) {
    const decorations = [];
    documentNode.descendants((node, position) => {
        if (node.type.name !== 'codeBlock') return;
        const language = node.attrs.language;
        if (!['javascript', 'markup', 'css'].includes(language) || node.textContent.length > 10000) return;
        let offset = position + 1;
        for (const token of Prism.tokenize(node.textContent, Prism.languages[language])) {
            const end = offset + token.length;
            if (typeof token !== 'string' && end > offset) {
                decorations.push(Decoration.inline(offset, end, { class: 'token ' + token.type }));
            }
            offset = end;
        }
    });
    return DecorationSet.create(documentNode, decorations);
}

export const codeHighlight = Extension.create({
    name: 'codeHighlight',
    addProseMirrorPlugins() {
        const plugin = new Plugin({
            state: {
                init: (config, state) => highlight(state.doc),
                apply: (transaction, previous) => transaction.docChanged ? highlight(transaction.doc) : previous,
            },
            props: { decorations: state => plugin.getState(state) },
        });
        return [plugin];
    },
});
