# Clients navigation

Use `c.l --page=2` (or `clients:list --page=2`) for the next 25 clients,
and `c.l --page=1` to return. Results show page counts and commands for adjacent
pages. `--q=search` applies across pages; `--limit` can reduce the page size but
cannot exceed 25. A page beyond the end resolves to the last page.

In the terminal, press `Tab` in the command input to move into the latest
resource table (for example after `c.l`). On a selected cell, `Tab` moves to the
next cell (in an editable table: the next editable cell, skipping ID and calculated
columns and continuing on the next row). After the last cell on the page, focus
returns to the input; `Tab` never changes page. `Esc` on a selected cell returns
to the input. The previously selected cell is remembered while the table is the
latest one.
Without a table, `Tab` keeps its normal behaviour. `Shift+Tab` on a selected cell
in a paginated table runs the next page command (shown under the table), keeps the
selected column and wraps to page 1 after the last page; it is added to history
like a typed command and is ignored while a wizard step is waiting. In a table
without further pages it does nothing, so focus never leaves for the browser's
address bar. Outside a selected cell,
`Shift+Tab` keeps normal focus order.
Arrow keys and clicks select native `td` cells inside `table`/`tbody`/`tr`;
boundaries do not wrap. `grid on/off` also target this terminal table when present.

In the Clients terminal table (`c.l`), every client field except ID is editable:
press `Enter` on a selected cell to edit (amber), `Enter` to save and `Esc` to
cancel. `Tab` while editing saves, waits for the server and opens the next
editable cell for editing; on an error the cell stays in edit mode. An unchanged
value advances without saving. `Shift+Tab` is ignored while editing. Clicking elsewhere discards the edit before saving. Once a save is pending,
Escape and clicks on other cells leave that edit intact until the response arrives.
Saving posts to the same
`admin_client_panel` endpoint, CSRF token and `ClientAdminService` validation as
the GUI row; errors are shown in the terminal and the cell stays in edit mode. The
cell shows the server-normalised value, and an open Clients GUI row is updated
unless that field has unsaved changes. ID and the project count are read-only
(darker cells).

In the Users terminal table (`u.l`, add `--all` to include inactive users), email
and username are editable in the same way. Cells post to the GUI's
`admin_user_panel` endpoint with the row's CSRF token and `UserAdminService`
validation, so duplicate or invalid emails and too short usernames are rejected
with the translated server error. Emails are saved lower-cased. Roles and active
status stay read-only in the table; change them in the Users GUI or with
`u.u`/`u.on`/`u.off`. An open Users GUI row is updated like a Clients row.

Other resource tables are navigable but not editable yet; a table
becomes editable when its terminal service passes `rowUpdate` to `_resource_list`.

Clients opened from the sidebar uses server pagination with 25 rows per page.
Previous/next loads the panel without reloading the document.

With Clients open, run `grid on` or use the cell-navigation button. Click a
data cell or use arrow keys to move the purple outline. Cells are read-only in
this mode; `grid off` restores normal editing. Navigation stops at row/page
boundaries. Changing pages resets navigation to off. Draft rows count towards
the 25 visible rows. Reload the list after creating clients to refresh page counts.

`terminal fullscreen` fills the browser workspace; `terminal restore` restores
the normal layout. The terminal button toggles the same state. History and output
remain intact. These commands run locally and are not wizard answers.

The cell-navigation controller owns selection only. Existing client-form and
client-list controllers still own saving and creation. No spreadsheet library
or new build system is introduced.

Use the expand arrows above the terminal output to enter fullscreen. The control
changes to a close icon in the top-right corner; it restores the compact terminal
without clearing output. `terminal fullscreen` and `terminal restore` remain available.
