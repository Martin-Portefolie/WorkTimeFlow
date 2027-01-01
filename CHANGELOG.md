# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed
- Keep the required GitHub Actions check named `Symfony and tests` across PHP upgrades.
- Update egulias/email-validator from 4.0.5 to 4.0.7 to address two high-severity email validation advisories.
- Keep the single company at ID 1 and preserve its rates when repairing an existing installation with a generated company ID.
- Shift+Tab moves backwards through terminal table cells, skipping read-only fields and saving before moving while editing. It replaces the former page-cycling shortcut; use the displayed commands to change pages.
- Keep Tab focus on the final terminal table cell after saving or navigating, including project deadlines. Esc still returns to the terminal input.
- Keep terminal size controls visible above the output: expand arrows open fullscreen, and a top-right close icon restores the compact terminal.
- Resolve the 33 dependency security advisories blocking CI by updating affected Symfony 8.1 components, UX Icons and Twig, together with required Symfony dependencies.
- Keep pending terminal cell saves intact when Escape is pressed or another cell is clicked before the response arrives.

### Added
- Open a Todo from Kanban to preview a reusable Tiptap editor with a Symfony HTML Sanitizer policy, Prism code highlighting, pasted screenshots and UX Dropzone file selection. Drafts remain in the dialog until closed.
- Document registered bundle and dependency licenses, frontend packages and open source release checks in [the license review](docs/dependency-licenses.md).
- Open Kanban with all accessible projects and one shared personal column. Filter by project or choose a project when creating a Todo.
- Show five responsive Kanban columns with project counts, the user's active tasks in the middle and teammates below. Claim available tasks directly from their cards.
- Personalize the profile dashboard with a greeting, current week, accessible projects, active Todo count and personal hours. Jump directly to a project board or the current timesheet.
- Navigate profile time registration by date or week and reopen the selected week on reload. Dashboard totals stay on the current week.
- Switch between dashboard, Kanban, weekly time and account panels from the profile top bar without reloading. The terminal slides in at full width above the active panel with a bottom-right fullscreen control, keeps its draft across panel changes and shows the keyboard shortcut for macOS (⌘ + .) or Windows and Linux (Ctrl + .) with one keycap per key.
- Combine My projects and Todos in the Kanban board with one dropdown showing the client, project and user's teams. Selecting a project opens its Todo board.
- Display each Todo reference in a compact badge that expands for longer numbers.
- Show active development and review in My log time and Team log time. Require a claim before moving Pending to Review and another claim before Done.
- Group the Kanban board by team and member. Members can take multiple Todos, including incoming Backlog work, and log time later.
- Compact the Kanban board with member initials, expandable team rows and a New Todo dialog next to the project selector.
- Create unassigned Backlog Todos from the profile board with project access and date validation. Update the board and dashboard count without a page reload.
- Allow Backlog and You to collapse independently while showing their Todo counts for the selected project.
- Show the signed-in user's active Kanban Todos in Time registration, including work with zero minutes. Keep personal time visible after handoff.
- Claim active Todos on the shared project board. Show the owner across team members' views and prevent concurrent claims. Backlog excludes time entries and assigned work accepts only the owner's time.
- Show personal time per Todo and save status changes by drag and drop or keyboard. The existing status form now accepts In Progress and checks CSRF tokens.
- Add a profile terminal at `/{_locale}/profile/` with local focus, Escape and fullscreen controls.
- Edit the project budget estimate in the terminal table (`p.l`) through the Projects GUI endpoint and shared `ProjectAdminService` validation. A decimal comma or dot with at most 2 decimals is accepted without currency conversion. An open GUI row follows the save unless its budget field has an unsaved change.
- Link project time estimate, budget and rate in both directions for the Projects GUI and terminal table: budget = hourly rate × minutes / 60 rounded to whole cents, and an edited budget sets the time to the nearest whole minute before the budget is recalculated from it (5 h at 200 = 1000; 1200 = 6 h). A rate of 0 gives budget 0, and a positive budget without a usable rate is rejected. The GUI updates the counterpart field immediately and respects the value edited last when another rate is selected.
- Changing the hourly value of a rate used by current projects now asks for confirmation in the Rates panel (and requires `--confirm` for `rates:update`) and then recalculates those projects' budgets from their stored minutes. The server enforces the confirmation; archived projects and rate currencies are not changed.
- Choose project priority in the terminal table (`p.l`) from a keyboard- and mouse-operable dropdown with translated labels, alongside typing `low`, `medium`, `high` or `critical` directly. Server validation is unchanged; Client stays read-only without a dropdown.
- Edit project priority in the terminal table (`p.l`) as `low`, `medium`, `high` or `critical` through the Projects GUI endpoint and shared `ProjectAdminService` validation. An open GUI row updates its priority select and label unless the select has an unsaved change; terminal grid sync now supports select fields.
- Edit the project time estimate in the terminal table (`p.l`) as whole minutes through the Projects GUI endpoint and shared `ProjectAdminService` validation. Exact minutes are kept, an empty value clears the estimate, and an open GUI row follows the save unless its hours slider has an unsaved change.
- Edit project names and deadlines in terminal tables (`p.l`) with Tab/Enter/Esc, shared GUI validation and synchronization that preserves unsaved GUI edits. Deadlines use ISO dates while editing, retain formatted display after saving, and update the GUI overdue warning. Other project fields remain read-only in the terminal table; `p.l` opens the current Projects GUI with matching filters and ordering.
- Edit users' email and username directly in the terminal table (`u.l`) with Enter/Tab, through the Users GUI endpoint and shared `UserAdminService` validation. Roles and active status stay read-only there. An open Users GUI row follows terminal saves, using the same sync helper as Clients.
- Excel-style Tab in terminal tables: Tab on a selected cell moves to the next (editable) cell, and Tab while editing saves, waits for the server and opens the next editable cell; errors keep the cell in edit mode. After the last cell on the page focus stays in the table; Esc on a selected cell returns to the terminal input. This replaces the earlier Tab toggle back to the input.
- Edit Clients directly in the terminal table (`c.l`): Enter edits a selected cell, Enter saves and Esc cancels. Saving uses the GUI endpoint and shared client validation, shows server errors in the terminal and updates an open GUI row. Address and postal code are now shown in the table; ID and project count stay read-only.
- Terminal client pagination via `c.l --page=2`, with page counts and previous/next command hints retaining search filters. Pages contain at most 25 clients.
- Press Tab in the terminal input to move into the latest terminal resource table and Esc on a selected cell to return, without leaving the terminal first; the last selected cell is remembered. Arrow keys and clicks navigate native HTML cells. Grid commands also target that table when available.
- Clients pagination with 25 rows per page, optional keyboard cell navigation (`grid on` / `grid off`), and terminal workspace fullscreen (`terminal fullscreen` / `terminal restore`). GUI buttons expose both modes.
- Each rate has its own currency. The company currency is the default for new rates and can be overridden per rate; changing the default leaves existing rates, amounts and currencies untouched. A migration copies the company currency to existing rates once. Rates used by a project cannot change currency.
- Editable Projects GUI with inline creation, client/rate/team selection, estimates, payment/archive status, validation and Danish/English browser tests. Client project modals open the editable project panel.
- Editable user role and active status in the admin GUI, including creation, with server-side protection against self-deactivation and removing your own administrator role.
- Inline user name/email editing and user creation in the admin GUI, with duplicate-email validation, automatically generated initial passwords delivered through the existing welcome-email queue, and Danish/English browser tests.
- Panther browser tests for Company and Clients in Danish and English, with an isolated SQLite database and CI screenshots on failure.
- Stable browser-test selectors for Company and Clients, unique field IDs, linked Company labels and a selector reference for upcoming Panther tests.
- Create clients directly in the admin GUI using the same validated form as editing; successful creation opens the saved client without a page reload.
- Editable client details in the admin GUI with AJAX saving, Danish/English feedback and shared validation for GUI and terminal updates.
- Region and currency dropdowns on the Company dashboard, with translated currency names, instant region filtering and server-side validation.
- Danish and English currency translation catalogues from the supplied IBAN table, organized by region, country and currency for use in Twig.
- Company currency selector (DKK default, EUR, USD), saved for rates and future invoices without converting amounts.
- Inline rate creation, editing and deletion on the Company dashboard, with Danish/English feedback, decimal validation and protection against deleting rates used by projects.
- Admin Timelog list, show, add wizard, update and confirmed delete commands, with list/detail GUI views.
- Required CI checks for changelog updates, database migrations and site smoke tests before merging.
- Admin Todo list and detail commands with terminal and GUI integration.
- Translations en and da
- Clients in general was updated
- Pagination on client sites
- search feature

### Changed
- Check registered Symfony bundles for MIT licenses in CI, isolate mail and queue transports in PHPUnit and cover same-origin form protection after the Symfony upgrade.
- Run Docker and CI on PHP 8.6.1 and refresh Symfony to 8.2.3, Tailwind CSS to 4.3.5 and TailwindBundle to 1.0.0. Pin CI actions to reviewed commits and audit frontend packages alongside Composer dependencies.
- Group the `Rate` entity properties before its accessors, with accessors following property order.
- Terminal fullscreen hides the focus/leave tiles so output and tables use the full width (keyboard shortcuts still work).
- Terminal resource tables show ID and calculated columns (counts, used/remaining time, project names) in a darker read-only style; an amber editing style is prepared for upcoming in-table editing. Purple remains the selection colour.
- Terminal table results open at the top of the new result instead of scrolling to its last row.
- Place the terminal fullscreen control alongside command-palette/history hints and make the fullscreen content fill the viewport. Escape continues to leave input focus without changing fullscreen mode.
- The Company panel is organised as spaced, stacked forms with a heading on top: company name first, then logo, default currency for new rates, a new-rate form with the preselected currency, and the rate list. Enter saves the company name.
- Apply security patches to 12 Symfony components and PHPUnit to resolve the dependency advisories blocking CI, without changing minor versions.
- Local Docker dev serves assets live through AssetMapper (no compiled `public/assets` outside prod), and a `tailwind` compose service rebuilds the CSS when templates or assets change.
- Use descriptive variable and query-alias names in the active admin/terminal implementation and its tests; keep project/team list queries in repositories.
- Compare architecture checks against the pull request base instead of the retired alpha branch, and generate the user test password hash dynamically.
- Upgrade to PHP 8.5 and Symfony 8.1 with refreshed Composer dependencies; CI uses PHP 8.5.12 and Docker builds reject older PHP security patches.
- Show project deadlines and overdue warnings directly in compact rows; use purple information buttons, amber editing accents and green save buttons.
- Show budget calculation results and missing-input feedback directly below the calculation button; cover rates of 30 with browser tests.
- Project time estimates use a 0–500 hour slider in five-hour steps, with live budget calculation and minute-based persistence; existing estimates remain unchanged until the slider is moved.
- Compact project rows with separate detail, budget/time, team and todo/log modals; include last update, deadline alerts, time totals, optional budget calculation and the existing Word download.
- Client rows show a clickable project count, opening a modal with active and archived projects grouped separately.
- Restore project counts and clickable project names in client rows, including after inline saves.
- Dashboard navigation loads the overview back into the admin panel and correctly updates the active sidebar item.
- Consistent compact save-status badges for company and clients; success messages dismiss automatically while errors remain visible.
- Client list supports editing directly in each row; creating a client inserts a subtly highlighted draft row at the top and saves in place.
- Reviewed currency catalogues against SIX ISO 4217: exclude nine fund codes from company currency choices and correct Norfolk Island to AUD.
- Currency dropdowns group currencies by their home region, so overseas usage does not put EUR or DKK under North America.
- Company sidebar and dashboard fall back to the default logo when the uploaded file is missing.
- Admin sidebar displays the company name and logo and updates immediately after saving, including name changes from the terminal.
- Time registration now checks project access and keeps each user's daily and weekly logs separate.

- Design


### Removed

## [Alpha 0.1]

### TODO
- reduce the admin section to a singlepage
- reduce the timeregistration section to a singlepage
  - timeregistration and todo should be cl/ci experince.

### Added
- docker-compose.prod.yml with traefik labels, and server setup
- frankenPhp, and Caddy

### Changed
- updated to symfony 7.3, and updated recipes.
- redesigned 


### Removed
- nginx
