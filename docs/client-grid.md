# Clients navigation

Use `c.l --page=2` (or `clients:list --page=2`) for the next 25 clients,
and `c.l --page=1` to return. Results show page counts and commands for adjacent
pages. `--q=search` applies across pages; `--limit` can reduce the page size but
cannot exceed 25. A page beyond the end resolves to the last page.

In the terminal, press `Tab` in the command input to move into the latest
resource table (for example after `c.l`). On a selected cell, `Tab` moves to the
next cell (in an editable table: the next editable cell, skipping ID and calculated
columns and continuing on the next row). After the last cell on the page, focus
stays on that cell; `Tab` never changes page. `Esc` on a selected cell returns
to the input. The previously selected cell is remembered while the table is the
latest one.
Without a table, `Tab` keeps its normal behaviour. `Shift+Tab` on a selected cell
moves to the previous editable cell, skipping read-only columns and crossing to
the previous row when needed. It stays at the first editable cell and never
changes page. Use the displayed page commands (for example `c.l --page=2`) to
change pages. Outside the table, `Shift+Tab` keeps normal focus order.
Arrow keys and clicks select native `td` cells inside `table`/`tbody`/`tr`;
boundaries do not wrap. `grid on/off` also target this terminal table when present.

In the Clients terminal table (`c.l`), every client field except ID is editable:
press `Enter` on a selected cell to edit (amber), `Enter` to save and `Esc` to
cancel. `Tab` while editing saves, waits for the server and opens the next
editable cell for editing; on an error the cell stays in edit mode. An unchanged
value advances without saving. `Shift+Tab` saves and opens the previous editable cell; validation errors keep the current editor open. Clicking elsewhere discards the edit before saving. Once a save is pending,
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

The `p.l` command opens the current Projects GUI panel with the same filtered
projects and ordering as the terminal results. In the terminal table, project names
and deadlines are editable with the same Tab/Enter/Esc workflow. The existing project GUI endpoint checks CSRF and uses
`ProjectAdminService` validation. Tab advances from name to priority and deadline, skipping the
read-only columns. Priority is edited as `low`, `medium`, `high` or `critical`
(the same values as the GUI select) and displayed as e.g. `HIGH` after saving;
other text, including translated labels, is rejected. While editing priority, a dropdown
under the cell lists the four values with their translated labels. Typing filters the list
and saves the typed text; Arrow Up/Down highlight an option and Enter/Tab save it; clicking
an option saves it. The stored value starts highlighted, and Esc cancels the edit. The cell
is an ARIA combobox while editing; focus never leaves it. Only enum fields get a dropdown:
Client stays read-only in the terminal table. A column gets one when its terminal service
passes `options` (value + translation key) for it. Dates are edited as `YYYY-MM-DD` and displayed as `DD/MM/YYYY`
after saving. Invalid dates keep the editor open; Esc restores the saved display.
The estimate (`Est.`) follows deadline. It is edited as whole minutes, e.g. `150`,
and displayed as `2h 30m` after saving; an empty value clears it. Hours notation
such as `2h` is rejected, so stored minute precision is never rounded.
The budget (`Budget`) follows the estimate and uses the GUI budget rule: a non-negative
amount with up to 13 integer digits and 2 decimals, written with a decimal comma or dot,
e.g. `1250,5`. No currency is converted.

Estimate and budget are linked through the project rate by `ProjectEstimateCalculator`,
shared by the GUI and the terminal:

- Budget = hourly rate × minutes / 60, rounded half up to whole cents (5 hours at 200 = 1000.00).
- Saving a budget sets the minutes to budget × 60 / hourly rate, rounded to the nearest whole
  minute; the stored budget is then recalculated from those minutes (1200 at 200 = 6 hours).
  The other cell in the terminal row and an open GUI row follow the saved pair.
- An empty estimate or budget clears both.
- A rate of 0 always gives a budget of 0.00; a positive budget is rejected. Without a rate
  there is no budget; a positive budget is rejected because no time can be derived from it.
- The Projects GUI sends `estimateSource` (`estimatedMinutes` or `estimatedBudget`) to say which
  value the user edited last; selecting another rate keeps that value and recalculates the
  other. A GUI save that changes neither estimate, budget nor rate keeps an older stored budget.
- Changing the hourly value of a rate used by current (non-archived) projects requires
  confirmation: the GUI asks before saving, and `rates:update` needs `--confirm`. After
  confirmation their budgets are recalculated from their stored minutes. Archived projects
  keep their budgets; the rate currency is never changed by this.

A cell save changes only the submitted field (and, for estimate/budget, its linked counterpart),
preserving relations and status. An open Projects GUI row follows the saved
name, priority, deadline, estimate or budget unless that field has an unsaved edit (for the estimate:
a moved hours slider; for the budget: a typed or calculated amount). Select fields count as unsaved when their value differs from the
rendered selected option. The GUI priority label and overdue warning follow synchronized values.
Used and Remaining in the terminal table are recalculated on the next `p.l`.
All other project columns remain read-only for now; edit them through the Projects GUI.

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

Tab on the final editable cell saves and leaves the cell selected. Repeated Tab
stays there; use Esc to return to the terminal input. This also applies to Clients
and Users.
