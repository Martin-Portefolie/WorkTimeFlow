# Todo editor

Open a card title in Kanban. The dialog requests the selected Todo through
`profile_todo_details`. Symfony verifies project membership before rendering.
The board remains on the page. This preview keeps edits and file selections
in the browser. Closing the dialog discards the draft after confirmation.

## Reusing the field

Add `App\Form\RichTextEditorType` to a Symfony form and render it with
`form_row`. The global Twig theme supplies the controls. The lazy
`rich-text` Stimulus controller mounts Tiptap on demand.
The original textarea is the submitted field. Prism highlights JavaScript,
HTML/XML and CSS through ProseMirror decorations. Plain text works for other
languages. Highlighting stops above 10,000 characters per code block.

The server-side form sanitizes submitted HTML using the `editor` policy in
`config/packages/html_sanitizer.yaml`. The field accepts up to 50,000 bytes
of sanitized content. Render stored values through the form, never as raw HTML.
Any future write endpoint must also validate the form, access, CSRF, file
content, size and image ownership before committing the change.

Image support is opt-in. The `data-image-url` field attribute enables PNG/JPEG
selection, drag and drop, and clipboard paste. An empty attribute is for local
previews. A private endpoint template may supply a `__key__` placeholder for
saved images. The editor appends referenced images to multipart form data as
`screenshots[key]`. Only attachment references and alt text survive HTML
sanitization on image elements. UX Dropzone handles separate file selection.
This preview has no upload or download endpoint.

## Local setup

Run `composer install`, `php bin/console importmap:install` and
`php bin/console tailwind:build --minify` in the development environment
after switching checkouts. No separate JavaScript build tool is required.
