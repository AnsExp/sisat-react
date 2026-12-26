# SISAT

Occupational health and safety system for Ecuador (Laravel 13, Inertia 3, React 19, TypeScript, Tailwind 4). This file holds the rules and decisions that must always hold. Pending work, the reasons behind decisions and the journal live in `diary/`.

## Working with the user

- Talk to the user in Spanish.
- Commits are the user's: do not commit or push unless asked.
- The user designs models and migrations for the main tables. Build on them; if one has a mistake, fix it and say what and why.
- Business, medical and legal questions are decided by the user or their boss. Offer options with a recommendation; do not settle them silently.
- Do not reopen a decision recorded here unless the user does.

## Diary (`diary/`)

The diary is Claude's own: its agenda, memory and notebook. Claude keeps it without being asked and may reorganize it freely; the user may read it, and may ask when or why something was decided.

| File | Holds | Read it |
|---|---|---|
| `HANDBOOK.md` | For whoever takes over the project, in Spanish: module status, maps of code and data, deploy, glossary | When something it describes changes |
| `AGENDA.md` | Dates, current work, what waits for whom | In full, at the start of every session |
| `DECISIONS.md` | Each decision with date, who, why and what was discarded | Before touching its area, or when asked |
| `BACKLOG.md` | Everything pending, by module | The section of the module at hand |
| `JOURNAL.md` | What was done, user opinions, observations | When context is needed |
| `FIRMAEC.md` | Guide to FirmaEC, in Spanish: options, permission, technical data, open questions | Before anything about the electronic signature |
| `BUCKET.md` | Guide to connect the Laravel Cloud bucket, in Spanish: code, panel, checks, backups | Before touching where the files are stored |
| `DEMO_SCENARIOS.md` | Walkthrough for the December 2026 demos, in Spanish | Until the demos are over |

- At the start of a session, first check that the branch is up to date with the remote: the user works from more than one machine.
- Write things down when they happen, not at the end: opinions the user gives, observations, urgent tasks, decisions.
- **The diary must let a newcomer understand and run the project the same day.** Keep `README.md` and `HANDBOOK.md` true: a change in modules, roles, tables, setup or deploy updates them in the same piece of work.
- When finishing a piece of work, add a short journal entry and update the agenda and backlog, including older notes it makes false.
- Say whose each thing is: user, boss or Claude. Never invent a reason; write `not recorded`.
- Decisions are never deleted: mark them as superseded and link the new one.
- A rule that must always hold goes in this file, with its reasons in `DECISIONS.md`.
- No health data, passwords or personal data: the diary is in Git.

## Product decisions

- **Data ownership**: the system is not sold. It belongs to our occupational health company, which loads and follows up the data of its client companies. The manager (client) is read-only (D-048), and only our company loads the data of the employees (D-065). No public sign-up, plans or subscriptions. When a contract ends, the client's data is exported and deleted, and its users lose access.
- **No "center" tenant**: the company is the only tenant level, and roles are per company.
- **Super admin** is the `users.is_super_admin` flag, not a role.
- **Functional first**: security hardening is deferred to the end of development, but must be done before production. Record the gaps found in `diary/BACKLOG.md`.
- **Global holidays** are reserved to us: they are loaded only by `HolidaySeeder`, never from the page. One holiday per day, counting global and own ones.
- **Hours worked** are supplied by each company, per year. The system does not compute them.
- **Professionals** are not a shared catalog: each company sees only those linked to it, though one may serve several.

## Data rules

- **Files are evidence**: never physically delete a document's file. Only its database record may be deleted.
- **Document files are encrypted** (D-058): save them only with `store_document()` or `put_document()` and read them only with `read_document()`, never with `storage()` directly.
- **A document belongs to a company** (`company_id`) and is attached to its owners with `$owner->documents()->attach($document)` (D-059). To take it away use `$document->removeFrom($owner)`, which deletes the record only when no owner is left.
- **Dismissed employees** are marked with `fired_at`, without soft deletes. Lists and counts of current staff use the `working()` scope.
- **Company isolation**: resolve the company with `CurrentCompany`, never from a submitted id. A record of another company answers 404.
- **Time zone** is `America/Guayaquil`, fixed in `config/app.php` (D-057). In the frontend, get today with `isoDate(new Date())`, never `toISOString()`, which is UTC.
- **Legal deadlines** in working days use `App\Support\WorkingDays`.

### FEMO

- The evaluation lives in `documents.snapshot`; there is no `femo_evaluations` table.
- The next evaluation is always one year after the last one; the physician does not choose it.
- An employee never evaluated is **pending**, not expired.
- The fitness certificate never shows diagnoses.
- Signatures are stamped on the PDF and never stored on their own, reused or logged. Do not call a drawn signature an "electronic signature".

### SISAT access (D-069)

- The staff in charge of an activity (`responsable`) opens and records it; the supporting staff (`support`) only reads it; for the other staff it is locked, evidence included. Check it with `SisatActivity::recordableBy()` and `viewableBy()`. The manager reads them all.
- The vulnerable groups are for the physicians (D-070): never show them to the safety monitor, dashboard included. The manager keeps reading them.

### SISAT activity storage

- Activities store their data in `sisat_results.data` by default. Complex ones may have their own tables (training already does; PPE will).
- Event activities without cases (accidents, diseases) count as 100 %. Work-to-do boards stay at 0 % when empty.

## Code

- Code, comments, this file and the diary in English, except `README.md`, `HANDBOOK.md`, `FIRMAEC.md`, `BUCKET.md` and `DEMO_SCENARIOS.md`, in Spanish; everything the user of the system sees in Spanish.
- Controllers stay thin: validation in Form Requests, logic in `app/Http/Services`, output through Resources, shared domain helpers in `app/Support`.
- **One migration per table** while there is no production (D-061): change the one that creates the table instead of adding another. With real data, always a new one.
- Fixed values are enums with a Spanish `label()`.
- Every new route in `web.php` carries its `permission:action.resource`, defined in `config/segsa_permission.php` and assigned in `CompanyRole`. The electronic signature has none on purpose: it is for every user (D-075). The UI never shows a button or link the user cannot use (`useCan`; in SISAT activities, `useCanRecordActivity`), but the server is what enforces it.
- SISAT activities reuse the generic boards (`components/sisat/`, `*Data`, `*Rules`, `*Result`) before creating new ones.
- **Always build the interface with shadcn components** (`resources/js/components/ui/`). If one is missing, add it from the catalog (`npx shadcn@latest add <name>`, never overwriting the existing ones) instead of making it by hand. Corners, colors and spacing come from the theme in `resources/css/app.css`: use `rounded-sm` to `rounded-3xl`, never fixed values like `rounded-[6px]`, so one parameter restyles everything (D-056).
- Dates use `DatePicker`, searches `SearchField`, list filters `SearchInput`, dashboard figures `StatTile` and empty lists `Empty`. Colors come from the theme (`success`, `warning`, `info`, `destructive`, `risk-*`, `--series-*`), never `red-600` or hex.
- In the frontend, use the Wayfinder routes and actions instead of written URLs. Those files are generated (`php artisan wayfinder:generate --with-form`): do not edit them.
- Ask before adding a dependency.
- Never log health data.

## Checks

- Every behavior change comes with Pest tests, including permissions and access from another company when they apply.
- Before calling work done: the related tests, `vendor/bin/pint --dirty`, `npm run types:check` and `npm run check`. For wide changes, `composer ci:check`.
- Report what was not run or failed.
- Never run `migrate:fresh` or anything else that wipes a database without asking.
