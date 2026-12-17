# Development agenda

Claude's working agenda and development journal for SISAT. Claude owns this file: it may rewrite, reorder or prune it freely. Rules and decisions that must always hold live in `CLAUDE.md`, not here.

Conventions: `[ ]` open, `[x]` done. Notes go under each item. Minutes in parentheses, e.g. (04:27), point to the reference demo video.

## Journal

Newest first. One line per session: what was done and what comes next.

- **2026-12-17** — Created `references/cie-10-clean.json` from `references/cie-10.json`, removing all entries with `level` 0 or 1; original preserved.
- **2026-12-17** — Simplified `references/cie-10-clean.json` by removing `level` and all numbered `code_N` fields, preserving `code` and `description`.
- **2026-12-17** — Sorted `references/cie-10-clean.json` by `code` ascending, with `A00` first.
- **2026-12-17** — Spanish everywhere: `lang/es/{auth,passwords,pagination,validation}.php` + `lang/es.json` (Fortify, notifications, settings toasts); before this, Laravel showed raw keys like `auth.failed` (no `lang/` folder with `APP_LOCALE=es`). Translated settings (profile, security, appearance, 2FA, delete account), auth pages (login, forgot/reset/confirm password, 2FA challenge), user menu and base `ui` accessibility labels. "Dashboard" kept on purpose. `app-header.tsx` (unused header layout) left as is.
- **2026-12-17** — `AuditLogSeeder` (last in DatabaseSeeder): fictitious demo trail, ~40 entries per company over the last 45 days, made by the company's manager/medical/monitor (and sometimes the super admin) on real records (employees, absences, FEMO documents, vulnerabilities, trainings, deleted holidays). It only adds rows, never deletes. Remove it (or skip it) when real companies go live.
- **2026-12-17** — Audit module on the user's `AuditLog` model: `App\Support\AuditTrail` listens to created/updated/deleted/restored of every model and stores user, company (record's `company_id`, the company itself, or the current one), table, record, IP, agent and old/new values (only changed fields; hidden attributes and timestamps left out; no-change updates and writes without a signed-in user skipped). Migration fixed (column names had a trailing space; user/company nullable + nullOnDelete; old/new nullable; agent text; indexes). Document bulk deletes now go one by one so they are audited. View `/audit-logs` (super admin only, permission `read.audit-logs` with no role) with filters by user, record and action and a changes dialog.
- **2026-12-17** — Doctors: the user created `doctors` (1:1 with `users`; made `user_id` unique). FEMO form gets `professional` from the logged-in user's doctor (section O read-only, `fromSystem`); `store` overrides the typed name/code with the doctor's. Users without doctor type it as before (accepted risk until the audit module). `UsersSeeder` gives doctor data to medico1–5, medico6 left without on purpose. Medical role got absences (read/store/update). Next: audit module (user to define scope).
- **2026-12-17** — HTTP sweep (Chrome extension not connected): the 38 medical activities, dashboard, employees, FEMO list/form and vulnerability pages load with their deferred props, no server errors. Found a demo blocker: `medical` (and `monitor`) had no `read.dashboard`, so login (home `/dashboard`) ended in 403. User decision: every role sees the dashboard (`CompanyRole`, RoleSeeder re-run locally). Demo data stays as is (the user will load the real companies, not their staff or progress). In the demo each professional gets a user and may do anything (test data).
- **2026-12-17** — Event case activities without cases count 100 %: config flag `empty_complies` read by `BoardProgress` (2.3.g, 7.b, 7.c, 7.d, 9.d, 9.e, 9.h) and own calculators `DataReview` (1.e), `ManagementPlanning` (1.f), `AccidentInvestigationProcedure` (5.a). Work-to-do boards stay 0 when empty: 8.c, 10.a, 10.f (`EmptyCaseActivitiesTest`). Suite 555/555. Demo runs locally, shared through a Cloudflare tunnel only during the presentation (so the local ID card bypass is fine). Hiding the security activities from the physician waits for the user's detailed instructions. Next: browser review of the medical activities.
- **2026-12-17** — Demo dates: 23 Dec (feedback from a first group of professionals) and 30 Dec (second group). Medical activities first, security later. FEMO worker signature: "Firmar y generar documentos" opens `components/signature/signature-dialog.tsx` (own canvas `signature-pad.tsx`, no dependency); the signature goes as a **JPEG** data URL (`worker_signature`, rule `App\Rules\SignatureImage`) because DomPDF needs GD for PNG with alpha and GD is not installed; stamped in section P of the evaluation and F of the certificate, excluded from the snapshot, never stored. Physician signs digitally later. Suite 542/542. Plan to the 23rd: browser review of the medical activities, cases without cases = 100 %, demo data and users, freeze on the 22nd.
- **2026-12-17** — Trainings moved to their own table (user designed `Training`, `Month`, `TrainingMode` and the migration). Claude fixed before migrating: added `year` (the program is yearly), `executed_at` and `mode` nullable (a programmed training is not executed yet), fillable `executed_at`, `documents()` as `morphMany`, `TrainingMode` labels (said Enero/Febrero). CRUD `TrainingController` (`trainings.store/update/execute/destroy`, permission `update.sisat-security|update.sisat-medical`; `/training` shortcut is now `index`), `TrainingService` (also progress), requests `TrainingRequest` / `TrainingExecutionRequest`, page props from `App\Http\Sisat\CommunicationTraining\HealthSafetyTraining`, progress in `App\Modules\CommunicationTraining\HealthSafetyTraining`, UI `components/trainings/` (program, edit, execute/correct, delete; evidence added, never replaced), `TrainingSeeder`, `Document::visibleIn` includes trainings. Removed the training branch of the generic program board and `TrainingModality`. Suite 538/538. Old `health-safety-training` rows in `sisat_results` are left orphaned (no data migration: no production yet).
- **2026-12-17** — Boss decisions recorded (see `CLAUDE.md`): random welcome page on each load, Annual Plan = fill in an existing format, company record gets province and canton/city, next FEMO always +1 year, FEMO signed by employee and physician on the company's signature pad (never stored), SISAT case activities without cases = 100 %, hours worked supplied by each company (probably company metadata), training and PPE get their own tables. Follow-up the same day: the pad works as a mouse (canvas → PNG to the controller), no signature log (deduced from other data), hours worked are yearly, physicians may serve several companies (no shared catalog), the user will write the training/PPE migrations, vaccination waits for the boss. Annual Plan formats exist (e.g. 2.3.d), but wait for the user's specific instructions.
- **2026-12-17** — PPE replacement (`App\Support\PpeReplacement`): each PPE of `ppe-efficiency-evaluation` has an optional useful life (`data.item.replacement_months`, 1–120) and deliveries (`data.deliveries[]`); due = last delivery + months, and the day the "delivered" step was checked counts as the first delivery. New actions `replacement` / `deliver` (`StepChecklistRules::actions()` hook), "Reposición" column + dialog (`StepChecklistData::itemExtras()`, table `extraColumn` hooks), dashboard tray kind `ppe` (overdue or due in 30 days). The "Vigente" step is not unchecked by an overdue replacement. Suite 528/528. Annual Plan parked until the user's boss explains it. **Next: FEMO signatures.**
- **2026-12-17** — Dashboard KPI "Accidentes abiertos": `accidents.open` is now a count per type (`AccidentClosure`: not closed, not erroneous, any date, incidents included); card shows the total and "Con baja · Sin baja · Incidentes". User rule: no other details on the card, the activity panel holds them.
- **2026-12-17** — Holidays page is now a year calendar (`components/holidays/year-calendar.tsx`: 12 months from Monday, year paginator within ±5 years, global holidays in rose and own in sky, tooltip with the name, click opens `holiday-detail-dialog.tsx` with edit/delete for own ones; click on a free day opens the form with that date). Restyled at the user's request and accepted: fixed-size round days, 6 weeks per month so cards align, holiday count in the header, current month highlighted, list of the month's holidays under each grid (click opens the detail). User rule: one holiday per day counting global + own and repeated ones (`Holiday::overlaps`, checked in `HolidayRequest`; message names the holiday already there).
- **2026-12-17** — Holidays (user designed `Holiday`: date, name, once, nullable company_id). Claude fixed the FK (`references('companies')` was invalid; `nullOnDelete` would turn a deleted company's holidays global) to `constrained()->cascadeOnDelete()`. `once` = that date only; otherwise repeats every year from its year (`Holiday::occurrenceIn`, scopes `forCompany`, `inYear`). `App\Support\WorkingDays::for($company)` (Mon–Fri minus global + own holidays, cached per request) now drives `AccidentNotice::dueDate`. CRUD `/holidays` (permissions `*.holidays`: manager all, monitor/medical read): each company manages only its own. User decision: global holidays are reserved to us, loaded only by `HolidaySeeder`; nobody (not even the super admin) creates, edits or deletes them from the page, and a `global` field sent is ignored. `HolidaySeeder`: 8 repeated national holidays since 2020 + Carnival/Good Friday 2026–2027 (verify against the official decree). Known limit: a holiday moved by decree must be added as a one-off, but the repeated original date still counts. Next proposed: support moved holidays, or scheduled hours worked.
- **2026-12-16** — Accident cases can be closed early (option B): reasons `AccidentClosureReason` (not applicable, qualified by the IESS (needs the notice presented), erroneous), stored in `data.closure`; reopening moves it to `data.closure_history`. Helper `App\Support\AccidentClosure` (closed = last stage or early closure). A closed case does not advance; not applicable / erroneous need no IESS notice; erroneous does not count in progress, dashboard chart nor the 5.c reconciliation. Generic hooks: `CaseBoardRules::steps()/otherStepRules()/canAdvance()`, `CaseBoardResult::storeOtherStep()`, board `canAdvance`/`renderActions`. Only early closures reopen. Dashboard KPI "Accidentes abiertos" (`stats.accidents.open`: accidents, not incidents, of any date, not closed, erroneous excluded; hint shows the year total). `SisatResultSeeder` closes some cases early (`closeAccidentEarly`: ~60 % of open incidents as not applicable, ~35 % of notified accidents as IESS qualified, ~8 % erroneous). Next proposed: corrective actions with owner and deadline.
- **2026-12-16** — Dashboard pending tray (`components/dashboard/pending-card.tsx`, `DashboardService::pending`): IESS notices of accidents not presented (10 working days, `AccidentNotice`), FEMO overdue or expiring, vulnerability conditions ending soon; sorted by deadline, 10 rows per kind with totals. Expiring vulnerabilities moved out of the attention card. User rule: never evaluated is **pending**, not expired; FEMO split into pending / expired / expiring / up to date (scopes `femoPending`, `femoExpired`, `femoUpToDate`; list filter `femo=expired`; tray shows "Sin evaluación" instead of an overdue badge). Next proposed: Ecuador holiday calendar (deadlines still ignore holidays).
- **2026-12-16** — Absence dashboard compares up to 4 periods like the vulnerability one (`?periods[i][from|to]`, `AbsenceDashboardService::compare()`): per-period tiles, days-by-cause chart and indicators table with change vs the first (red up, green down), then the full detail of the most recent period. Shared `components/periods-form.tsx` and request trait `ParsesPeriods`; `PeriodComparisonChart` takes title/description. Old `?from&to` dashboard URLs now fall back to the current year.
- **2026-12-16** — Company legal representative stored in `company_metadata` key `ceo` (`Company::CEO_KEY`, accessor `ceo`, scope `withCeo()`): full name, cédula (EcuadorianIdCard), position required; email, phone, appointment date optional. Asked in the company form (create, edit, info page), shown in a "Representante legal" card on the info page, seeded. Existing companies have none until edited (the form then requires it). Pending boss: rest of the company record (province/canton, IESS employer number, declared workers).
- **2026-12-16** — FEMO filter "Por vencer" (`femo=expiring`) with a months selector (`femo_months`, 1–12, default `Employee::FEMO_EXPIRING_MONTHS` = 2, shared with the dashboard); scope `femoExpiring()`. Dashboard FEMO tiles "Pendientes" and "Por vencer" link to the filtered employee list. Next proposed: dashboard pending tray.
- **2026-12-16** — Five welcome page proposals in `resources/js/pages/welcome.tsx.1` … `.5` (glass card, centred blurred, dark side panel, card with cover, editorial); the user renames the chosen one to `welcome.tsx`. Delete the rest afterwards.
- **2026-12-16** — Visual: dashboard KPI cards with coloured icon tiles and progress bars, FEMO coverage bar, section titles (kept; the hero banner was removed by the user). Welcome page reduced to the essentials at the user's request (internal users already know the system): split screen, hero image (`public/images/hero.jpg`, 2400 px copy of `public/hero.jpg`) on the left, logo + name + login/dashboard button on the right. Waiting for the user's opinion; the original `public/hero.jpg` (1.8 MB) is unused.
- **2026-12-16** — Quick access menu (Ctrl+K): employees and SISAT activities, each by its permission; route `permission:read.employees|read.sisat`; built without `cmdk` (Dialog + own keyboard handling). Suite 472/472.
- **2026-12-16** — Cédula rule `EcuadorianIdCard` in `EmployeeRequest` (bypassed when local: remove before production, see debt); tests use `validIdCard()` from `tests/Pest.php`. Employee timeline ("Historial" card). Suite 466/466.
- **2026-12-16** — User moved employee dates into the create migration: `hired_at` (required, replaces `hire_date`; its add migration was deleted) and `fired_at` (replaces `dismissed_at`). Renamed everywhere (older journal lines were rewritten by the rename). Hire date now required in the form and in the CSV import (`fecha_ingreso` column, also DD/MM/AAAA); `EmployeeSeeder` (unused, was missing `birthday`) now sets both dates. Suite 452/452. Local DB needs `migrate:fresh --seed`.
- **2026-12-16** — Dismissal reworked by the user: no soft delete, only `fired_at`; readmit action (clears it, `destroy.employees`), list filter `status=dismissed`, `working()` applied to every current-staff list and count (FEMO list, SISAT boards and calculators, workspaces, info, vulnerability groups, absence employee search, dashboards). FEMO cell shows "Despedido". Suite 451/451.
- **2026-12-16** — Employee dismissal: user added `hired_at` + soft deletes to the create migration; renamed to `fired_at` (it is the dismissal date, `hired_at` is the hiring date). `employees.dismiss` (`destroy.employees`), scopes `working()` / `employedFrom()` in dashboard, employee, absence and vulnerability metrics; dead `destroy` action removed. Local DB needs `migrate:fresh --seed`.
- **2026-12-16** — User directive: document files are evidence and are never physically deleted, only their records (added to `CLAUDE.md`). Absence delete adjusted; `Document::deleteWithFile()` removed.
- **2026-12-16** — Absences: edit and delete (routes `absences.update` / `absences.destroy` nested under the employee, 404 for another employee or company, overlap rule ignores the edited absence, document records deleted, files kept); `AbsenceService::yearSummary()` shared by the absences page and the new card on the employee page. Note: Wayfinder must be generated with `--with-form` (the Vite plugin uses `formVariants`). Next: remove single documents of an absence, if needed.
- **2026-12-16** — `FemoSeeder` (after `CompanySeeder`): per employee, deterministic (Xoshiro seeded with a hash of the id), ~15 % without evaluation, ~15 % expired, ~15 % expiring in 2 months, ~55 % up to date; evaluation + certificate as small hand-made PDFs, employee takes the aptitude. Extracted `Database\Seeders\Concerns\WritesSimplePdf` from `SisatResultSeeder`. Lesson: `each()` over a query the loop changes skips rows; use `eachById()`. Local DB seeded (1643 employees). Suite 433/433.
- **2026-12-16** — Dashboard FEMO card (`components/dashboard/femo-card.tsx`, `DashboardService::femo`): pending / expiring in 2 months / up to date, non-overlapping, link to `femo.index`. New scope `Employee::femoEvaluatedAfter`. Quick version "to get out of a hurry"; the fuller "Today" inbox (KPIs, expiring list in "Por atender", aptitude distribution) is still open. User restored `memory_limit=512M` in `phpunit.xml`. Suite 431/431.
- **2026-12-16** — FEMO status in the employee list (user's design): `employees.work_aptitude` (user edited the create migration; local DB needs `migrate:fresh --seed`), saved by `FemoService::store` (Claude fixed: it was assigned but never saved). Pending rule: no `femo_evaluation` newer than a year (`Employee::femoPending`, `femoValidSince`, `withLastFemo`/`loadLastFemo`). List column and employee page use `components/employees/femo-status.tsx`; filter `femo=pending|up_to_date` (also on the FEMO index, same component). Suite 430/430 only with `memory_limit=512M`: at 128M it now fails every run.
- **2026-12-16** — FEMO demo data replaced with real data: new columns `users.professional_code` (profile settings) and `employees.hired_at` (employee form, detail page, seeder). The form prefills professional name/code from the logged-in user, hire date, clinical history number = ID card, establishment = workspace; institution and file number start empty. Suite 428/428. Note: the user dropped the `phpunit.xml` `memory_limit` change; the full suite sometimes exceeds 128M in `InfoControllerTest` (passes on rerun).
- **2026-12-16** — User split the FEMO into two PDFs (`femo-evaluation`, `femo-certificate`, keys `femo_evaluation` medical / `femo_certificate` not medical), returned as a zip through `ZipService`, and linked employee documents for download. Claude polished it (return type, `.zip` name, leftover `console.log`), rewrote the FEMO tests (zip contents, certificate never shows diagnoses) and raised the test `memory_limit` to 512M in `phpunit.xml` (DomPDF made the full suite exceed 128M). Suite 423/423.
- **2026-12-16** — Added `App\Http\Services\ZipService::download(array $documents, $filename)`: zips `Document` files from the `local` disk into the system temp folder, numbers repeated names, skips missing files, deletes the zip after sending (`tests/Feature/ZipServiceTest.php`). Not wired to any route yet. Proposed next: FEMO end to end (download links, certificate, remove demo data).
- **2026-12-16** — User decision: security is deferred to the end; build a product that looks functional first (see `CLAUDE.md`). Findings parked for later: `read.sisat-confidential` is never enforced (manager and monitor can open the 38 physician activities), and `AbsenceResource` returns `diagnosis_code` to the manager.
- **2026-12-16** — Closed small debt: `CiiuResource` file rename, `SisatResultResource` returns `data`, deleted `pages/users/show.tsx`; confirmed `tsc` clean, server-side route permissions and company checks already in place. Suite 417/417. Decided: no "center" tenant (see `CLAUDE.md`). Added audit module as a future item. Created `CLAUDE.md`; translated this file to English. Open question for the user: `/CLAUDE.md` is listed in `.gitignore`, so it does not sync between machines yet.
- **2026-12-16** — Risk matrix module (`risk_matrices`, `hazards`, INSHT method, heat map, versions, seeder). Needs a deeper review.
- **2026-12-15** — Roadmap rebuilt from the Segsa demo. Removed employee vital signs (now per FEMO evaluation). `documents.sha256` no longer unique. Roles and permissions per company.

## Estimate (2026-12-16)

Revised at the end of 2026-12-16 (very productive day: 19 journal entries, tests 417 → 478; part of it was rework of dismissal and welcome): estimate kept at 8–12 weeks, most likely 8–10 if the pace holds; first production release lowered to 4–5 weeks. Biggest risk: decisions pending from the user's boss (pending tray, next FEMO date, welcome page) and medical/legal review. Re-check after one or two more weeks.

About 8–12 more weeks for everything below, including 1.5–2 weeks of hardening before production. A first production release limited to the essentials (clinical data separation, legal compliance, signed FEMO with certificate) could take 5–6 weeks. Main risks: growing scope, doctor and legal review.

## Product direction (reference demo)

Items from the **Segsa** demo (`Video Demo.mp4`, 19 min, reviewed 2026-12-14), an Ecuadorian occupational health system close to what we want. A guide to features and rules, not a design to copy. "Exists" / "Partial" marks what the project already has.

Unlike the demo, the system is **not sold**: it belongs to our occupational health company, which loads and follows up each client company's data (see "Data ownership" in `CLAUDE.md`). No public sign-up, plans or subscriptions. At contract end, the client's data is exported, deleted and its users lose access.

### Core decisions raised by the demo
- [x] **Tenant model**: decided 2026-12-16, no "center" level; keep roles per company. See `CLAUDE.md`.
- [ ] **Strict clinical data separation** (deferred to the end of development) (the backbone of the demo): each role sees only what it needs and **the API refuses clinical data** to whoever is not entitled, not just hidden in the UI (15:54). Same as SISAT's "Health data access" item, but system-wide.
- [ ] **Hours worked**: decided 2026-12-17: **each company supplies the figure**, we do not compute it (no biometric clock, no scheduled man-hours). Reported **per year**. Where it is stored is still open, most likely `company_metadata`. Feeds the frequency/severity indexes and the absenteeism rate.

### Roles (8 system profiles + custom roles) (13:40–18:41)
Today: `manager`, `monitor`, `medical`, permissions in `config/segsa_permission.php` and `CompanyRole::permissions()` (see "User ↔ company assignment").
- [ ] **Occupational physician**: FEMO, certificate signing, dispensary, surveillance, SISAT.
- [ ] **Medical director**: administers the system and also has clinical access.
- [ ] **Safety and hygiene**: accidents, risk matrix, PPE, training, indicators. **No clinical records** (09:24).
- [ ] **Client company (HR)**: portal with its payroll, coverage and overdue evaluations. Certificates show fitness, limitations and recommendations, **never diagnoses** (15:19). Per `CLAUDE.md`, client users may get read or write access on request.
- [ ] **Nursing**: dispensary and vaccination; **does not sign evaluations** (16:08).
- [ ] **Reception**: imports payroll, delivers certificates, issues invoices, no diagnoses (16:34).
- [ ] **Administrator**: manages everything **without clinical access**; sees the evaluation list and certificates, not diagnoses (17:22).
- [ ] **Psychology**: psychosocial evaluation and FEMO support.
- [ ] **Custom roles**, permission by permission, grouped (companies and payroll, evaluations, dispensary, surveillance…). Clinical permissions flagged as confidential (13:54).
- [ ] **Confidentiality agreement** (MSP Ministerial Agreement 00025-2025): before first access to clinical data the user reads, accepts and signs it; without it, nothing clinical is visible (18:10).

### Cross-cutting legal compliance
- [ ] **Access audit (LOPDP)**: who viewed, created, edited, signed or exported each record, when and from which IP. **Every clinical read is logged.** Filters by user, action and entity; CSV export (14:08). Tracked as the future "Audit module" below.
- [ ] **Worker data authorization**: the record shows "No data authorization" until there is one (04:15).
- [ ] **Portability**: export all of a client company's data, clinical included, as a ZIP of JSON (14:27, 17:33).
- [ ] **Privacy policy acceptance (LOPDP)** on the user's first access (01:27).
- [x] **Ecuador holiday calendar** for every business-day deadline (10:13). Done 2026-12-17 (`Holiday`, `WorkingDays`, `/holidays`). Pending: holidays moved by decree, local (canton) holidays once the company has a canton.
- [ ] **(Low priority) Way for us to register global holidays** (every company) without the seeder, e.g. an artisan command or a super-admin-only screen. Not needed yet: the global ones barely change (Independence, Flag Day, Labour Day, Christmas, New Year) and live in `HolidaySeeder`.

### Home and navigation
- [x] **Random welcome page** (boss decision 2026-12-17: all six were liked): each load shows one of the six at random. Turn `welcome.tsx` (split screen) and `welcome.tsx.1` … `.5` into real components and pick one per request; nothing is deleted. Done by the user (commit 538eeb8).
- [ ] **"Today" inbox** (partial 2026-12-16: dashboard FEMO card with pending / expiring / up to date counts): 4 KPIs (active workers, evaluation coverage, overdue evaluations, open accidents) and **pending items sorted by legal deadline**: vulnerable-group checkups, overdue or due evaluations, late training, IESS notices, unapproved Annual Plan, overdue PPE replacements, unsigned records, workers without evaluation. Side panel: fitness distribution and signed evaluations per month (02:18–02:48). Partial: pending tray with IESS notices, FEMO and vulnerability conditions; KPIs exist, "open accidents" counts every open case of any date with a per-type breakdown (2026-12-17); PPE replacements added 2026-12-17; missing late training, Annual Plan (waiting for the boss), unsigned records (needs FEMO signatures) and the side panel (fitness distribution, evaluations per month).
- [x] **Global search with Ctrl+K** (2026-12-16): `QuickSearchController` (`/quick-search`, JSON) + `components/quick-search.tsx` in the sidebar header; employees by name or ID card (fired ones marked) and SISAT activities with a page (accent-insensitive). Pending: sections and quick actions ("Registrar ausencia", "Nuevo empleado"); the header layout (`app-header.tsx`) does not include it.
- [x] Light/dark theme toggle (17:38).

### Companies and workers
- [ ] **Company record with official catalogs**: CIIU 4 (exists), **province and canton/city** (confirmed by the boss 2026-12-17; INEC catalog), **IESS employer code** (03:08, not confirmed). List shows RUC, activity, workers (active / declared) and risk.
- [x] **ID card (cédula) validation with the official check-digit algorithm** (03:59). Done 2026-12-16: `App\Rules\EcuadorianIdCard` (10 digits, province 01–24 or 30, third digit < 6, module 10) in `EmployeeRequest`. Pending: the CSV import does not use it yet; ID types (passport, other) not supported.
- [ ] **Worker record**: hire date (done 2026-12-16, `employees.hired_at`), schedule, shift, contract type, job risk level, risk exposures, blood type "only with verifiable card" (04:00). Partial: CIUO-08 search exists.
- [x] **Dismissed workers** (2026-12-16): "Despedir" / "Readmitir" on the employee page, "Activos / Despedidos" filter; only `fired_at`, no soft delete, see `CLAUDE.md`. Pending: no reason field; exit FEMO not linked; seeders have no dismissed employees; employee import does not offer to readmit an existing dismissed id card.
- [x] **Worker list** with current fitness, next evaluation date and an "overdue only" filter (03:20). Done 2026-12-16, **needs a deeper review**. Next date is always last + 1 year, and stays so: decided 2026-12-17 (legal minimum of one year), the physician does not set another interval.
- [x] **Worker timeline** (2026-12-16, `EmployeeTimelineService`, deferred `timeline` prop, "Historial" card): hire, dismissal, FEMO (type + aptitude, never diagnoses), absences (only with `read.absences`), vulnerability groups, other documents. Pending: training and accidents (they live in SISAT `data`).
- [ ] **Payroll CSV import** (does not read `hired_at` yet) with a downloadable template and per-row validation before import (16:34). Partial: `employees.import` exists.

### FEMO (04:27–06:52)
Extends the **FEMO** block under "Started modules".
- Decision (2026-12-15): no `femo_evaluations` table. The validated evaluation lives in `documents.snapshot` (JSON). Preload, addenda, coverage and pending lists must build on that snapshot.
- [ ] **New evaluation** from the worker: type (pre-employment, periodic, return-to-work, exit…) and date. **Preloads** history, lifestyle, work history and risks from the last signed evaluation.
- [ ] Official MSP form in **7 steps** (exists) **with autosave** ("Saved 03:39 p.m.").
- [ ] **AUDIT (alcohol) and Fagerström (tobacco) screenings** with automatic score and risk.
- [ ] **BMI computed** from weight and height.
- [ ] Job risks as a matrix by type: physical, mechanical, chemical, biological, ergonomic, psychosocial.
- [ ] **ICD-10 (CIE-10) diagnosis** search over ~14,000 codes, by code or word; each marked presumptive (PRE) or definitive (DEF). Diagnoses never print on the certificate.
- [ ] Fitness (fit, fit under observation, fit with limitations, unfit) with notes. Next periodic evaluation is always **one year** later (decided 2026-12-17), not chosen by the physician.
- [x] **Worker signs** the evaluation on the company's signature pad (done 2026-12-17: dialog at the end of the form, stamped on both PDF, not stored). The physician will sign digitally later (`.p12`).
- [ ] **Professional signature**: requires authorization, vital signs, at least one diagnosis and fitness. Then the evaluation is **immutable**.
- [ ] **Addendum**: correcting a signed evaluation creates an addendum; the original is voided but **never deleted**. Voiding is also possible.
- [ ] **Numbered HCU081 fitness certificate** (CERT-2026-0037), **no diagnoses**, PDF.
- [ ] **Email the certificate** to the company's HR contact (or another address).
- [ ] **Full FEMO PDF**, blocks A–P, for the clinical record. Partial: the PDF is generated.
- [ ] Evaluation states: draft, signed, voided. Each marked "Confidential".

### Dispensary (07:05–07:59)
- [ ] **Morbidity care**: worker, type, reason, current illness, vital signs, ICD-10 diagnosis, work-related (no / possible / yes), treatment.
- [ ] **Medication handed out from the kit** automatically **decrements stock** (quantity, dose, frequency).
- [ ] **Sick leave automatically becomes an absence.**
- [ ] **Medicine kit**: inventory with batches, expiry, low-stock and near-expiry alerts.
- [ ] **Vaccination**: each dose with batch and next dose date. Ties to the pending `immunization-program` decision (one record per worker and vaccine).

### Absenteeism (07:59–08:22)
Extends the **Absenteeism** module.
- [ ] Collects dispensary sick leaves and **external certificates** from IESS or private doctors ("Register certificate").
- [ ] Indicators **per 200,000 hours**: absenteeism rate (lost working days ÷ scheduled), frequency and severity indexes, lost days and episodes. Uses **working days**, not calendar days.

### Vulnerable groups (08:22–08:53)
Extends the **Vulnerable groups** module.
- [ ] Conditions: pregnancy, breastfeeding, disability, **substitute for a person with disability**, chronic disease, catastrophic disease.
- [ ] Condition data: expected due date, detail, **workplace measures**, start date.
- [ ] **Checkups with next checkup date** and an overdue alert.
- [ ] **Legal inclusion quota**: 25+ workers → at least 4 % with disability (substitutes count). Per company: "2 of 3 required · 1 missing".
- [ ] Sensitive data: health staff only.

### Occupational diseases (08:53–09:12)
- [ ] Cases with the **five qualification criteria**, notice deadlines and documents per **IESS Resolution C.D. 513** (arts. 43, 45) and the **ILO 2010 list**.
- [ ] **Business-day traffic light** for IESS notice and documents ("IESS notice: 4 business days · 17 Dec 2026").
- [ ] Filters by company, open or all cases. Marked confidential.

### Work accidents (09:34–10:30)
Extends `accident-investigation-procedure`.
- [ ] **Record**: worker, date and time, type (at work, commuting…), place, activity, description, mechanism, agent, **injuries** (body part, type, severity), lost days, first aid, temporary/permanent/fatal disability.
- [ ] **Investigation**: immediate, basic and root causes, **corrective actions with owner and deadline**. Solves indicator 5.a.3.
- [ ] **10 business-day deadline to notify IESS**, counting Ecuador holidays.
- [ ] States: open, under investigation, closed, not applicable (no-injury incident), qualified by IESS. Summary: accidents this year, lost days, pending notices, open cases.

### Risk matrix (10:30–11:13)
- Done 2026-12-16, **needs a deeper review**: code, the screen in the browser, and whether the INSHT table, hazard types and controls match what the company uses.
- [x] `RiskMatrixSeeder` (after `CompanySeeder`): hazards from a catalog by CIIU risk; versions 1.0 and 2.0 for medium/high-risk companies; the smallest low-risk company has none. Deterministic per company.
- [x] **INSHT general method**: risk level (trivial, tolerable, moderate, important, intolerable) from probability × consequence. `HazardRiskLevel::assess()` (not `RiskLevel`, which is the CIIU risk); `Hazard` recomputes `risk_level` on save; the form previews with the same table (`components/risk-matrices/risk-level.ts`).
- [x] **Heat map**; clicking a cell filters its hazards (`risk-heat-map.tsx`).
- [x] **Hazard**: area, process, type, risk factor, description, exposed position and workers, **controls by hierarchy** (elimination, substitution, engineering, administrative, PPE; JSON), owner, target date, status. Table `hazards`.
- [x] **Versioned matrix per company**. Table `risk_matrices`, module `/risk-matrices`. Only the current version is editable (older ones 403); a new version may copy the current hazards.
  - Permissions `read/store/update.risk-matrices`: monitor all, manager read-only. **To confirm**, and whether the physician should see it (today no).
- [ ] Link with SISAT activities `work-hazard-baseline` and `hierarchy-risk-controls`, which store their own data in `sisat_results` (see "SISAT activity storage" in `CLAUDE.md`).
- [ ] Specific methods for psychosocial and ergonomic risks (today all use the general method), PDF/Excel export, hazards per worker (today per position).

### PPE (11:13–11:39)
- [ ] **PPE delivery**: worker, date, items (helmet, gloves, boots…) with size and quantity. **Worker signs the record on a tablet.**
- [x] **Scheduled replacements by service life**, with overdue and next-30-days lists. Done 2026-12-17 per PPE item of the SISAT activity (not per worker): dashboard tray + "Reposición" column. Per-worker deliveries come with "PPE delivery".
- [ ] Summary: deliveries this year, items delivered, overdue replacements, unsigned records.

### Training (11:39–11:59)
Extends **Training**.
- [ ] **Course catalog** (or free topic): company, title, topic, date, duration, facilitator, mode (in person, virtual, hybrid), state (planned, done, cancelled).
- [ ] **Invite the whole payroll in one click**; record **attendance and grades**.

### Indicators (11:59–12:23)
- [ ] **IESS reactive indexes** (Res. C.D. 513, 200,000-hour base): frequency, severity and risk rate, **formula explained** next to each. Inputs: workers, hours worked, accidents, lost days, qualified occupational diseases.
- [ ] Health surveillance indicators of the Sistema Único de Trabajo.
- [ ] **CSV and PDF export** for the January annual report.

### SISAT and Annual Plan (12:27–13:40)
Extends the **SISAT** block under "Started modules".
- [ ] **SISAT category per company** (I–V) by headcount and risk, and **required minimum staff** (arts. 16–19, tables 2–4). Partial: only used to decide which activities apply.
- [ ] **Components auto-checked when evidence already exists** in the system (evaluations, training, drills…). Today each activity is filled separately.
- [ ] **Mark a component as met without evidence, with a mandatory supporting note.**
- [ ] **Professional visits** (art. 19): date/time, minutes, workers seen, activities, components. Chart of minutes per month vs the **40 min per worker per month** minimum in categories I–III.
- [ ] **Annual Occupational Health Plan** (cross requirement T.1, not in Table 1; prototype `references/activities/cross_requirements/annual_health_plan/`). Decided 2026-12-17: **there are formats and we fill them in**, one of them `references/docs/2 Análisis y recopilación de información/2.3 Identificación y evaluación de riesgos para la ST/Formato_Evaluacion_Seguimiento_Promocion_y_Prevencion_SISAT_Comp_2.3d.docx` (and its `.xlsx`). **Do not start: the user will give specific instructions first.** Art. 28: 8 minimum contents, **approved by the employer before 31 Dec of the prior year**; indicators T.1.1 (contents + approved on time) and T.1.2 (execution ≥ 90 %). Input: conclusions of the general diagnosis (1.b). Warning in "Today" while unapproved.
- [ ] Downloadable **compliance report**. Component states: met, partial, pending.

### System administration (14:27–15:10)
- [ ] **Organization settings** (our company): name, legal name, RUC, **ACESS establishment code**, address, city, province, phone, email, logo, printed on FEMO, certificate and reports. Also the **periodic evaluation interval** (e.g. 12 months). Partial: companies have a logo.
- [ ] **My profile**: name, ID card, specialty, **MSP professional code** (done 2026-12-16 as optional `users.professional_code`; required to sign; printed on FEMO and certificate), phone, confidentiality agreement status, password change. Overlaps "Signing professionals".
- [ ] **Users by invitation**: emailed link to set a password; specialty and professional code. Partial: CRUD at `/users`.
- [ ] **SRI electronic invoicing**: services with VAT, XAdES-BES signed invoices (offline scheme), RIDE PDF. Only if the system will invoice.

### Access and account (00:57–02:05)
- [ ] Password recovery with a 2-hour link and Spanish validation messages. Fortify probably covers it; review the texts. Texts translated 2026-12-17 (`lang/es`); the 2-hour expiry is still to set (`auth.passwords.users.expire`).
- [ ] **Responsive design** for desktop, tablet and phone (collapsible menu).
- [x] Settings pages translated to Spanish (2026-12-17), with Laravel language files.

## New modules

- [x] **Main dashboard with real data**: `DashboardController` uses `CurrentCompany`; no `random_int` left in `app/`.
- [ ] **Absenteeism** (`/absences`)
  - [x] Table `absences`: `starts_on`, `ends_on`, cause (`AbsenceCause`), optional ICD-10, notes. Documents in `documents` with key `absence_document` (`Absence::DOCUMENT_KEY`).
  - [x] Register from the list (employee search) or the employee page. No overlapping absences for the same employee; `AbsenceRequest` also rejects an already-registered file (a leftover from the old unique `sha256`, see debt).
  - [x] List with filters, page per employee (`/absences/{cédula}`, this year's days), dashboard per period (days by cause, trend, areas, top employees and diagnoses, medical absenteeism rate).
  - Unconfirmed decisions: calendar days, whole days only, end date required, optional certificate. Medical causes for the rate: common illness, work accident, occupational disease (maternity/paternity excluded).
  - [ ] The rate uses current headcount and calendar days; indicator 79 asks for "scheduled working days". Revisit with hours worked.
  - [x] Edit and delete absences from the list and the employee's absences page (`update.absences` / `destroy.absences`; delete asks for confirmation and removes the document records, never the files: see `CLAUDE.md`). Editing adds documents (max 5 in all); removing a single document is not possible yet.
  - [ ] Link with return-to-work FEMO (2.2.e) and SISAT work accidents (severity index).
  - [x] Access to absences from the employee page: card with this year's summary and the 5 latest, link to `/absences/{cédula}`; only with `read.absences`.
- [ ] **Training and PPE get their own tables** (decided 2026-12-17; **training done 2026-12-17**, PPE waits for the user's migration): they stay SISAT activities (`health-safety-training`, `ppe-efficiency-evaluation`) with their sidebar shortcuts (`TrainingController`, `EPPController`), but move out of `sisat_results` into dedicated tables and models. Migrate existing data. **The user designs the migrations**, then we develop on them. The PPE replacement done on 2026-12-17 (`data.item.replacement_months`, `data.deliveries`) moves with it; PPE per type vs per worker is settled by the user's migration.
- [ ] **Vulnerable groups**
  - [x] Shared catalog, only in `VulnerabilityGroupSeeder` (no CRUD; old CRUD, request and dialog removed).
  - [x] Dashboard `/vulnerability-groups/dashboard`: up to 4 periods, bars per group and period, monthly trend (quarterly/yearly for long ranges), table. An employee counts if the condition is valid at any point in the period.
  - [x] Employees per group in a date range: `/vulnerability-groups/{slug}`.
  - [x] Assign the group from the employee modal, separate form (`EmployeeController::vulnerability`, `EmployeeVulnerabilityRequest`, `EmployeeService::updateVulnerability`, route `employees.vulnerability`).
    - A new group starts today (`valid_from`); keeping the group keeps its start and only changes the optional end date (not past) and notes.
    - Changing or removing closes the current one with `valid_to` = yesterday (history for the dashboard); if it started today it is deleted (same-day correction).
    - Only for saved employees. Either form closes the modal on save; unsaved data in the other is lost.
  - [x] FEMO priority care shows the catalog with the employee's groups valid today, read-only and not submitted (`FemoRequest` no longer validates `priority_care`).
  - [ ] Unify the "Condition" option of `vulnerable_groups_followup` in `config/sisat_boards.php` with the catalog.
  - Existing: models `VulnerabilityGroup`, `EmployeeVulnerability`, filter in `employees/dashboard`, SISAT page `information-analysis/vulnerable-groups-followup`. Check what to reuse.
- [ ] **Company-wide indicators**
  - Note: `work_aptitude` defaults to `fit` for employees never evaluated; the UI shows "Sin evaluación" when there is no FEMO, so the default is never displayed.
  - [ ] **Hours worked** (cumulative and per employee): empty because there is no source. **Undecided.** Decided 2026-12-17: supplied by each company (see "Hours worked" above); per-employee hours are not available. Frequency/severity indexes and the absenteeism rate depend on it. See "scheduled man-hours" above.
- [ ] **Signing professionals** (proposal, awaiting approval)
  - Regulation (Agreement 00004-2026, art. 19): 1–99 workers (categories I–III) → periodic documented visits, at least 40 min per worker per month; 100+ (IV–V) → permanent staff, 8 h/day. 1–24 workers with low risk → exempt from SISAT (art. 25).
  - [ ] Table `professionals`: name, ID card, type (physician, psychologist, nursing, OSH technician), ACESS/SENESCYT or MDT registration, optional `user_id`. No `company_id`: an external physician may serve several companies.
  - [ ] Table `company_professional`: mode (visits or permanent), start/end dates, default flag.
  - [ ] Legal representative as `companies` columns (name, ID card, title).
  - [ ] When issuing a document, choose the signer and snapshot their data and the legal representative's, so old documents don't change.
  - Decided 2026-12-17: not a shared catalog. A company hires its own occupational physician, who may also happen to serve other companies (hence no `company_id` on `professionals`, the link is `company_professional`). Each company sees only the professionals linked to it. Signature: drawn on the pad (see "Signatures on documents").
  - Later: record visits and check the 40 monthly minutes per worker.
- [ ] **Signatures on documents** (decided 2026-12-17): the company has a **signature pad** (signing as on paper). Whenever a document needs it, the relevant party signs and the signature is **stamped on the PDF**; signatures are **never stored** in the database nor kept for reuse. FEMO is signed by the **employee (patient) and the physician**. The signed PDF itself is kept as a document (evidence).
  - The pad works as a mouse (user 2026-12-17): show a canvas, send the signature as an image (PNG) to the controller, stamp it on the PDF. No vendor SDK.
  - A canvas dialog on PDF export; signed with mouse, finger or pen. Not legally binding: call it "Authorization" or "Acknowledgement", never "electronic signature" (legal validity in Ecuador needs an accredited certificate such as FirmaEC).
  - Flow: canvas → PNG (`toDataURL`) sent with the request; Laravel checks it is a real PNG (`getimagesizefromstring`, ~200 KB max, bounded size); Blade inlines it as `data:image/png;base64` with name, ID card and date; PDF stored with `store_document()`.
  - [ ] React signature component: `devicePixelRatio` scaling, `touch-action: none`, Pointer Events, "Clear" button, no blank signatures, trim whitespace.
  - No `signatures` table and no signature log (decided 2026-12-17): who signed and when is deduced from other data (the document, its date, the employee and the professional).
  - [ ] Prototype on FEMO export (fitness certificate).
  - [ ] Then: worker consents on tablet (`references/`: confidentiality agreement and health data authorization), report delivery receipts, training, drills.
  - To decide (ours): `signature_pad` library (new dependency) or own canvas component. Decided: FEMO employee and physician; no saved signatures.
  - Later, for legal validity: sign the same PDF with the physician's `.p12` certificate.
- [x] **Audit module** (first version 2026-12-17): writes of every model with old/new values, `/audit-logs` view for super admins, demo trail seeder. Reads (LOPDP access audit) still pending, see compliance section.
  - Who viewed, created, edited, signed or exported each record, when and from which IP, with filters and export. Details under "Access audit (LOPDP)".
  - Becomes more important once client-company users get write access to their data.

## Started modules

- [ ] **SISAT**
  - Module and activity slugs are unique system-wide, though migrations don't enforce it.
  - Translated from the Livewire version (`resources/views/pages/sisat`) by groups of activities that behave alike. Ignore the `companies/` folders (suspended experiment).
  - React pattern: page `sisat/modules/{module}/{activity}.tsx`, data in `App\Http\Sisat\{Module}\{Activity}`, rules in `App\Http\Requests\Sisat\...` (may define `messages()`), saving in `App\Http\Services\Sisat\...`, stored in `sisat_results.data` by default (complex activities may use their own tables, see `CLAUDE.md`).
  - Module pages (`sisat.module`) redirect to `sisat.show`; per-module summaries paused until their content is decided.
  - Generic boards in `components/sisat/` with base classes `*Data`, `*Rules`, `*Result`: `case-board` (`CaseBoard*`, `CaseResource`; `IncidentBoard*` extends it with enums), `step-checklist`, `workers-board` (one record per worker, previous one goes to `data.history`), `program-board`, `report-board`, `schedule-board`, `document-board` (`DocumentStage`), `general-diagnosis/diagnosis-board` (`Diagnosis*`), `module-summary` (`SisatProgressService::module`, `ModuleComplianceData`). Many are configured in `config/sisat_boards.php`.
  - [x] **Guidance and planning**: `data-review` (case board), `management-planning` (case board, 6 change types, worker as requester), `process-mapping`.
    - [ ] SISAT-FOR-01F data not yet stored: planned execution date, impacted population, positions or SEGs, hazards by risk factor, preventive plan by scope (`references/fallas de documento.md`, section 3).
  - [x] **Information analysis**: diagnosis per employee (`general-`, `mental-`, `physical-diagnosis`; progress = workers with a diagnosis ≤ 1 year ÷ total, `DiagnosisCalculate`); step checklists (`exposure-groups-identification`, `industrial-hygiene-evaluation`, `ppe-efficiency-evaluation`, `exposure-agents-analysis`, `occupational-exams-matrix`, `work-hazard-baseline`); per worker (exams and vulnerable groups, **manual for now, should be fed by FEMO**); program, report, cases and schedule boards (`basic-services-inspection`, `risk-control-systems-followup`).
    - [ ] Indicator 2.1.e.2 (non-conformities closed on time): needs a closing record.
    - [ ] Module page with `module-summary` (paused).
  - [x] **Communication and training**: `risk-communication-worker` (workers board), `health-safety-training` (program board; `training => true` asks for mode, assessed and passed for indicator 3.b.3). Module page with `module-summary`.
  - [x] **Preventive actions**: `hierarchy-risk-controls` (`components/sisat/hierarchy-risk-controls/`), `safety-plans` (step checklist). Module page.
    - [ ] Indicator 4.a.2 (risks reduced to tolerable): needs a risk reassessment record.
  - [x] **Work accidents**: `accident-investigation-procedure` (incident board). IESS notice deadline (10 working days) in `App\Support\AccidentNotice`, no holidays. Module page.
    - [ ] Indicators 5.a.3 (corrective actions with owner and deadline), 5.a.4 (procedure requirements), frequency and severity indexes.
  - [x] **Emergency preparedness**: `major-accident-risk-evaluation`, `emergency-action-plan` (document board), `emergency-equipment-maintenance` (schedule board), `emergency-contingency-plans` and `brigade-recruitment-training` (step checklists), `first-response-training` (per worker), `drills-execution` (program). Module page.
    - [ ] Indicators 6.c.2 (brigade members who know the plan), 6.e.2 per brigade member (today per brigade), 6.g.2 (drill findings closed), first-response time, annual expiry.
  - [x] **Occupational diseases**: `clinical-findings-analysis`, `non-occupational-factors-exclusion`, `occupational-disease-investigation` (case board), `similar-exposure-groups-diseases` (steps per SEG). Module page.
    - [ ] 7.d.1 reporting deadline of suspected cases, 7.d.2 procedure requirements, early-sign prevalence per SEG, incidence rate.
  - [x] **General health care**: `immunization-program` (per worker), `public-health-programs`, `workplace-mental-health-program` (program), `primary-health-care-program` (cases, indicator 8.c.1). Module page.
    - [ ] 8.d.1 mental health program elements, 8.d.2 mental health cases followed up, medical absenteeism rate.
  - [x] **Records maintenance**: step checklists (`occupational-health-policies-records`, `health-care-records`, `compliance-evidence-records`, `occupational-exposure-records`), cases (`occupational-diseases-records`, `work-accidents-records` via `RegisteredCasesData`, `control-entities-records`), `health-records-updating` (per worker, one PDF per update). Module page.
    - [ ] 9.h.1 request deadlines, 9.f unauthorized access incidents.
  - [x] **Monitoring and evaluation**: `health-work-data-analysis`, `trends-indicators-analysis` (report board), `quality-improvement-program`, `new-health-services-needs` (cases), `occupational-epidemiological-research` (program), `internal-audit-compliance` (steps per applicable component). Module page.
    - [ ] 10.a.1 improvement action deadlines, 10.d.2 key indicators meeting target, 10.e.2 annual audit requirements.
  - Livewire-only leftovers: `GeneralDiagnosisQuery`, enums `HealthRecordsUpdating*`, `QualityImprovementProgram*`, `OccupationalEpidemiologicalResearchStatus`.
  - **Pending decisions** (recommendations):
    - [ ] Deadlines: 7.d.1, 9.h.1, 10.a.1 measure on-time closing but cases have no due date. Recommend an optional due date on the case board (solves all three).
    - [ ] **Health data access** (postponed during development; **resolve before production**): no role checks inside SISAT; `read.sisat-confidential` is defined but never enforced (only a UI badge), so any user with `read.sisat` sees records, clinical findings and vaccines. Also `AbsenceResource` returns `diagnosis_code` to the manager. `DocumentController` already restricts to the current company or SISAT templates, and medical documents (`Document::MEDICAL_KEYS`) require `read.medical-documents`. Permissions exist (`read.sisat-confidential`, `update.sisat-medical`, `read.medical-documents`…); apply them to SISAT routes and data.
    - [ ] `immunization-program` keeps one record per worker (a second vaccine pushes the first to history). Recommend one record per worker and vaccine. **Waiting for the boss** (2026-12-17).
    - [ ] Annual validity: documents older than 12 months (6.a.1) and previous years' training (6.d.1) still count. **Kept as is for now** (user 2026-12-17): still to be defined.
    - [x] Case activities with no cases (accidents, diseases) show 0 %. **Decided 2026-12-17: 100 %**. Done 2026-12-17 for the event boards (flag `empty_complies`); 8.c, 10.a and 10.f are work to do and stay 0 when empty.
- [ ] **FEMO** — occupational medical evaluation (paused)
  - Page `femo/form` (route `femo.form`), 7 steps following the official form (sections A–P + certificate). `femo-form-dialog.tsx` is unused.
  - System-computed fields (`fromSystem`) have no `name` and are not submitted; CIUO comes from the employee.
  - [x] Vital signs per evaluation (2026-12-15): weight and height required, blood type and laterality asked each time on purpose; validated by `FemoRequest`, stored in the PDF and `documents.snapshot`. Validation ranges await a physician's review.
  - [x] PDF: `FemoController::store` validates and fills `documents/occupational-certificate.blade.php` (from `references/FORMULARIO EVALUACIONES OCUPACIONALES 2025 FINAL 2.xls`: A–P in 3 pages + certificate). Stored on the `local` disk as an employee document (key `femo_document`, `FemoService::DOCUMENT_KEY`); data in `documents.snapshot`. Checks the employee's company (404). No request logging (health data). No logo yet.
  - [x] Form submits to `femo.store` from the last step; server errors show a list and jump to the first step with an error. `femo.form` checks the employee's company.
  - [ ] `App\Support\FemoCatalog` duplicates the lists in `femo-risk-factors.tsx` and `femo-physical-exam.tsx`; send them from the backend.
  - [ ] Blood type and laterality options duplicated in `femo/form.tsx`; `FemoRequest` already uses enums `BloodType`, `Laterality`.
  - [ ] Priority care: PDF uses groups valid on the care date; screen uses today's.
  - [ ] Store the priority-care groups of the care date in the snapshot too (today only in the PDF).
  - [x] Employee documents are listed in `employees/show` with a download link (route `document`).
  - [ ] Decide whether `FemoRequest` rejects gyneco-obstetric, pregnancy and breastfeeding data for men (today only hidden).
  - [x] **Needs a deeper review.** Replaced the `demo` data in `form.tsx` (2026-12-16): professional name and code from the logged-in user (`users.professional_code`, editable in profile settings), hire date from `employees.hired_at`, clinical history number = ID card, establishment = workspace (editable); institution and file number are typed by the physician.
  - [ ] Errors shown as a list, not next to each field.
  - [ ] Confirmation on cancel or save draft.
  - [x] Certificate generated from the evaluation (`documents/femo-certificate.blade.php`, no diagnoses). Saving returns a zip with both PDFs.
  - [ ] File names are in English (`certification-femo-…`, `evaluation-femo-…`) while the UI is Spanish: confirm with the user.
  - [ ] Existing databases may still hold documents with the old key `femo_document`, which is no longer in `Document::MEDICAL_KEYS` (security, deferred): migrate them to `femo_evaluation` before production.

## Known bugs and debt

- [ ] **Audit gaps**: not recorded are query-builder writes, DB cascades (deleting a company or employee removes children with no row each), role assignments (`model_has_roles` pivot) and anything run from console/seeders. Decide whether managers may see their company's log (it shows clinical values, e.g. FEMO snapshots).
- [ ] **Doctors: screen to link a doctor to a user** (create/edit `doctors`: id card, professional code, specialty, phone, email). Postponed by the user (2026-12-17); today doctors only come from `UsersSeeder`. When done, consider dropping `users.professional_code` and printing more doctor data on the FEMO.
- [ ] **Demo PC (before 23 Dec): install Laravel Herd** and serve the app with it instead of `php artisan serve`, which handles one request at a time (several professionals will use it at once through the Cloudflare tunnel; FEMO generation blocks everyone). Then: `.env` and `APP_URL` for the tunnel, `optimize:clear` + `optimize`, run `RoleSeeder` (dashboard permission), create one user per professional, back up the database (`pg_dump`) so it can be restored before the 30 Dec demo.
- [x] **Absences for the `medical` role**: decided and done 2026-12-17 (read, store, update; destroy stays with the manager).

- **Observation (no fix needed, 2026-12-17): signatures travel without transparency.** The pad exports a JPEG on a white background (`SignaturePad::toDataUrl`, rule `SignatureImage`), so the stamped signature is a white rectangle, not a transparent stroke. It does not harm the process (the PDF signature cells are white). Reason: DomPDF needs the GD extension to embed a PNG with alpha, and GD is not installed. If that decision changes (GD available, or transparent signatures over a background or stamp), switch the canvas to PNG, drop the white fill and accept `image/png` in `SignatureImage`.

- [ ] **Before production: remove the local-environment bypass of `App\Rules\EcuadorianIdCard`** (every ID card passes when `APP_ENV=local`, so fake seeded data can be edited). The seeders generate invalid ID cards (`numerify`), which only works because of that bypass.

- [ ] **Theme-aware SVG company logo**: `AppLogoIcon` shows `public/logo.jpeg` (fixed image) and the favicon points to it; temporary for catalog screenshots.
  - [ ] Put the SVG in `resources/js/components/app-logo-icon.tsx` with `fill="currentColor"` or CSS variables; if multicolor, a light and a dark version.
  - [ ] Check it in the sidebar (`app-logo.tsx`), mobile header, login, 403/404 and `welcome.tsx`. The colored square around the logo was removed in `app-logo.tsx` and `welcome.tsx`: decide whether it returns.
  - [ ] Favicon: restore `favicon.ico`, `favicon.svg`, `apple-touch-icon.png` in `app.blade.php` from the new logo (`favicon.svg` may use `prefers-color-scheme`).
  - [ ] Then delete `public/logo.jpeg` if unused (FEMO PDF also lacks a logo).
- [ ] **Leftovers from the old unique `documents.sha256`** (now a plain index; the same file may belong to several owners, one copy on disk, download resolves through `Document::visibleIn`): decide what to do with the duplicate-file rejection in `AbsenceRequest`, the `firstOrCreate` in `FemoService` and the "Folio" in `SisatResultSeeder`.
- [ ] **`risk-control-systems-followup` progress**: `RiskControlSystemsFollowup` counts the current month as due, the schedule totals don't. Decide which is right.
- [ ] To decide: the CIUO search offers all 4 levels; seeders assign only level 4. Restrict search and validation to level 4?
- [ ] `EmployeeController::destroy` has no route (dead code).
- [ ] **User ↔ company assignment**
  - Done: roles per company with Spatie `teams` (`company_id`, `App\Support\CompanyTeamResolver`); `CurrentCompany::allowed()` = companies where the user has a role (all for `users.is_super_admin`), switching to a non-allowed one is 404. Roles `manager`, `monitor`, `medical` (`App\Enums\CompanyRole`, `RoleSeeder`); `User` helpers `hasRoleInCompany()`, `isSuperAdmin()`, `isManager()`, `isMonitor()`, `isMedical()`. Permission dictionary `config/segsa_permission.php` (`action.resource`), super admin passes everything (`Gate::before`), the UI gets `auth.permissions` (`useCan`, `ProtectedComponent`, `NavItem.permission`). Every `web.php` route has `permission:...` except `current-company.update` and personal settings.
  - Done: user CRUD at `/users` with companies and roles in one form (super admin → no roles; otherwise at least one company with at least one role). `User::companyRoles()` reads roles across companies. Routes need `read/store/update/destroy.users`, which no role has: only super admins manage users. Super admins cannot demote or delete themselves. Checking super admin wipes their company roles.
  - [ ] Confirm unrequested grants: `read.sisat` and `read.documents` for all three roles, `read.vulnerability-groups` for the physician.
  - [ ] Confirm that created users (or users whose email changes) are marked verified, or let them verify themselves.
  - [ ] Existing users without roles must get at least one company on their next edit.
  - [ ] To decide: allow users without companies (today the only way to revoke access is deleting the user).
  - [ ] Who may create, edit and delete companies (`CompanyController`): today anyone with the permission; the list shows all companies.
