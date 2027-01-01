import { Controller } from '@hotwired/stimulus';
import { Editor } from '@tiptap/core';
import Image from '@tiptap/extension-image';
import StarterKit from '@tiptap/starter-kit';
import { codeHighlight } from '../lib/code_highlight.js';

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['input', 'toolbar', 'surface', 'language', 'error', 'image'];

    connect() {
        const input = this.inputTarget;
        this.images = new Map();
        this.form = input.form;
        this.onFormData = event => this.appendImages(event.formData);
        this.form?.addEventListener('formdata', this.onFormData);
        this.editor = new Editor({
            element: this.surfaceTarget,
            content: input.value,
            editable: !input.disabled,
            injectCSS: false,
            extensions: [
                StarterKit.configure({
                    heading: { levels: [2, 3] },
                    link: { openOnClick: false, defaultProtocol: 'https' },
                }),
                codeHighlight,
                ...(input.hasAttribute('data-image-url') ? [this.privateImage(input.dataset.imageUrl)] : []),
            ],
            editorProps: {
                handlePaste: (view, event) => this.receiveImages(event.clipboardData?.files),
                handleDrop: (view, event) => {
                    const target = view.posAtCoords({ left: event.clientX, top: event.clientY });
                    return this.receiveImages(event.dataTransfer?.files, target?.pos);
                },
                attributes: {
                    role: 'textbox', 'aria-multiline': 'true', 'aria-readonly': String(input.disabled),
                    'aria-label': input.labels[0]?.textContent.trim() || input.name,
                },
            },
            onUpdate: ({ editor }) => {
                input.value = editor.isEmpty ? '' : editor.getHTML();
                input.dispatchEvent(new Event('input', { bubbles: true }));
            },
            onTransaction: ({ editor }) => this.updateToolbar(editor),
        });
        input.hidden = true;
        if (this.hasToolbarTarget) this.toolbarTarget.hidden = false;
        this.updateToolbar(this.editor);
    }

    disconnect() {
        this.form?.removeEventListener('formdata', this.onFormData);
        this.editor?.destroy();
        for (const image of this.images.values()) URL.revokeObjectURL(image.url);
    }

    // Resolve only local attachment references. Pasted HTML cannot supply a remote image URL.
    privateImage(urlTemplate) {
        const images = this.images;
        return Image.extend({
            addAttributes() {
                return { 'data-attachment': { default: null }, alt: { default: '' } };
            },
            parseHTML() {
                return [{
                    tag: 'img[data-attachment]',
                    getAttrs: element => /^[a-f0-9]{32}$/.test(element.dataset.attachment) ? {} : false,
                }];
            },
            addInputRules() { return []; },
            renderHTML({ HTMLAttributes: attributes }) {
                const key = attributes['data-attachment'];
                const src = images.get(key)?.url ?? (urlTemplate ? urlTemplate.replace('__key__', key) : null);
                return ['img', { ...attributes, src }];
            },
        });
    }

    chooseImage() {
        this.imageTarget.click();
    }

    insertImage() {
        this.receiveImages(this.imageTarget.files);
        this.imageTarget.value = '';
    }

    receiveImages(files, position) {
        if (!files?.length || !this.hasImageTarget) return false;
        this.errorTarget.textContent = '';
        const content = [];
        for (const file of files) {
            if (!['image/png', 'image/jpeg'].includes(file.type)) {
                this.errorTarget.textContent = this.element.dataset.richTextImageError;
                continue;
            }
            const bytes = crypto.getRandomValues(new Uint8Array(16));
            const key = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
            this.images.set(key, { file, url: URL.createObjectURL(file) });
            content.push({ type: 'image', attrs: { 'data-attachment': key, alt: file.name } });
        }
        if (content.length) this.editor.chain().focus().insertContentAt(position ?? this.editor.state.selection.from, content).run();
        return true;
    }

    // Only upload images still present when the form is submitted, including after undo.
    appendImages(data) {
        this.editor?.state.doc.descendants(node => {
            if (node.type.name !== 'image') return;
            const key = node.attrs['data-attachment'];
            const image = this.images.get(key);
            if (image) data.set('screenshots[' + key + ']', image.file);
        });
    }

    updateToolbar(editor) {
        if (!this.hasToolbarTarget) return;
        for (const button of this.toolbarTarget.querySelectorAll('[data-command]')) {
            const command = button.dataset.command;
            if (!['undo', 'redo'].includes(command)) button.setAttribute('aria-pressed', String(editor.isActive(command)));
        }
        this.languageTarget.value = editor.getAttributes('codeBlock').language || '';
    }

    format(event) {
        this.errorTarget.textContent = '';
        const chain = this.editor.chain().focus();
        switch (event.currentTarget.dataset.command) {
            case 'bold': return chain.toggleBold().run();
            case 'italic': return chain.toggleItalic().run();
            case 'underline': return chain.toggleUnderline().run();
            case 'heading': return chain.toggleHeading({ level: 2 }).run();
            case 'bulletList': return chain.toggleBulletList().run();
            case 'orderedList': return chain.toggleOrderedList().run();
            case 'code': return chain.toggleCode().run();
            case 'codeBlock': return chain.toggleCodeBlock().run();
            case 'undo': return chain.undo().run();
            case 'redo': return chain.redo().run();
            case 'link': return this.editLink();
        }
    }

    language() {
        const language = this.languageTarget.value || null;
        this.editor.chain().focus().setCodeBlock({ language }).run();
    }

    editLink() {
        const address = window.prompt(this.element.dataset.richTextLink, this.editor.getAttributes('link').href || 'https://');
        if (address === null) return;
        const chain = this.editor.chain().focus().extendMarkRange('link');
        if (!address) return chain.unsetLink().run();
        if (!URL.canParse(address) || !/^https?:\/\//i.test(address)) {
            this.errorTarget.textContent = this.element.dataset.richTextInvalid;
            return;
        }
        chain.setLink({ href: address }).run();
    }
}
