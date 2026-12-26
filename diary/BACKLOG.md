# Backlog

Everything pending by module, with notes on what exists. Read the section of the module at hand; what comes first is in `AGENDA.md`.

`[ ]` open, `[x]` done. Minutes in parentheses, e.g. (04:27), point to the reference demo video. `D-0XX` points to `DECISIONS.md`.

## Product direction (reference demo)

Items from the **Segsa** demo (`Video Demo.mp4`, 19 min, reviewed 2026-12-14), an Ecuadorian occupational health system close to what we want. A guide to features and rules, not a design to copy. "Exists" / "Partial" marks what the project already has.

Unlike the demo, the system is **not sold**: it belongs to our occupational health company, which loads and follows up each client company's data (see "Data ownership" in `CLAUDE.md`). No public sign-up, plans or subscriptions. At contract end, the client's data is exported, deleted and its users lose access.

### Core decisions raised by the demo
- [x] **Tenant model**: decided 2026-12-16, no "center" level; keep roles per company. See `CLAUDE.md`.
- [ ] **Strict clinical data separation** (deferred to the end of development) (the backbone of the demo): each role sees only what it needs and **the API refuses clinical data** to whoever is not entitled, not just hidden in the UI (15:54). Same as SISAT's "Health data access" item, but system-wide.
- [ ] **Hours worked**: decided 2026-12-17: **each company supplies the figure**, we do not compute it (no biometric clock, no scheduled man-hours). Reported **per year**. Where it is stored is still open, most likely `company_metadata`. Feeds the frequency/severity indexes and the absenteeism rate.

### Roles (8 system profiles + custom roles) (13:40–18:41)
- [x] **No button or link the user cannot use** (asked by the user, done 2026-12-24): every page and the 59 SISAT activities checked in a browser with the three roles.
- [ ] **Health data still sent to the manager** (seen 2026-12-24, goes with the strict separation above): the page of the employee carries the vulnerability in force and the absences carry the names of their certificates, though the page no longer shows them.
- [ ] **"Exportar" of the process mapping does nothing** (seen 2026-12-24): give it a function or remove it.
Today: `manager`, `monitor`, `medical`, permissions in `config/segsa_permission.php` and `CompanyRole::permissions()` (see "User ↔ company assignment").
- [ ] **Occupational physician**: FEMO, certificate signing, dispensary, surveillance, SISAT.
- [ ] **Medical director**: administers the system and also has clinical access.
- [ ] **Safety and hygiene**: accidents, risk matrix, PPE, training, indicators. **No clinical records** (09:24).
- [ ] **Client company (HR)**: portal with its payroll, coverage and overdue evaluations. Certificates show fitness, limitations and recommendations, **never diagnoses** (15:19). The client is read-only (D-048) and does not load employees (D-065).
- [ ] **Nursing**: dispensary and vaccination; **does not sign evaluations** (16:08).
- [ ] **Reception**: imports payroll, delivers certificates, issues invoices, no diagnoses (16:34).
- [ ] **Administrator**: manages everything **without clinical access**; sees the evaluation list and certificates, not diagnoses (17:22).
- [ ] **Psychology**: psychosocial evaluation and FEMO support.
- [ ] **Custom roles**, permission by permission, grouped (companies and payroll, evaluations, dispensary, surveillance…). Clinical permissions flagged as confidential (13:54).
- [ ] **Confidentiality agreement** (MSP Ministerial Agreement 00025-2025): before first access to clinical data the user reads, accepts and signs it; without it, nothing clinical is visible (18:10).

### Cross-cutting legal compliance
- [ ] **Access audit (LOPDP)**: who viewed, created, edited, signed or exported each record, when and from which IP. **Every clinical read is logged.** Filters by user, action and entity; CSV export (14:08). Partial: writes are recorded since 2026-12-17 (see "Audit module"); reads, signatures and exports are not.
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
- [ ] **Tables on mobile** (user, 2026-12-18, idea only): on phones the tables do not show whole. Maybe show them as a list on small screens. Not decided, and not known to be a problem: the professionals decide after the demos.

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
- [x] **BMI computed** from weight and height (2026-12-17, commit 8307348).
- [ ] Job risks as a matrix by type: physical, mechanical, chemical, biological, ergonomic, psychosocial.
- [ ] **ICD-10 (CIE-10) diagnosis** search over ~14,000 codes, by code or word; each marked presumptive (PRE) or definitive (DEF). Diagnoses never print on the certificate. Search done 2026-12-18 (D-043, 10,978 codes); check whether PRE/DEF is in the form.
- [ ] Fitness (fit, fit under observation, fit with limitations, unfit) with notes. Next periodic evaluation is always **one year** later (decided 2026-12-17), not chosen by the physician.
- [x] **Worker signs** the evaluation on the company's signature pad (done 2026-12-17: dialog at the end of the form, stamped on both PDF, not stored). The physician will sign digitally later (`.p12`).
- [ ] **Professional signature**: requires authorization, vital signs, at least one diagnosis and fitness. Then the evaluation is **immutable**.
- [ ] **Addendum**: correcting a signed evaluation creates an addendum; the original is voided but **never deleted**. Voiding is also possible.
- [ ] **Numbered HCU081 fitness certificate** (CERT-2026-0037), **no diagnoses**, PDF.
- [ ] **Email the certificate** to the company's HR contact (or another address).
- [ ] **Full FEMO PDF**, blocks A–P, for the clinical record. Partial: the PDF is generated.
- [ ] Evaluation states: draft, signed, voided. Each marked "Confidential".

### Dispensary (07:05–07:59)
- [ ] **Morbidity care** (CRUD done 2026-12-23; medicines handed out and instructions done the same day, D-052; missing: work-relatedness, the visits in the employee timeline): worker, type, reason, current illness, vital signs, ICD-10 diagnosis, work-related (no / possible / yes), treatment.
- [x] **Medication handed out from the kit** automatically **decrements stock**. Done 2026-12-23 (D-052): quantity per medication; dose and frequency are written in the instructions.
- [ ] **Sick leave automatically becomes an absence.**
- [x] **Medicine kit** (D-050, 2026-12-23): stock, minimum, incomes, discharges, adjustments, kardex and low-stock filter. Batches and expiry are not wanted (D-054).
- [ ] **Morbidity dashboard**, exportable as a report (requested 2026-12-23, after the first demo). Dashboard done the same day (`/dispensary/dashboard`); PDF done the same day, only totals and without names. Names left out by decision (D-053). Missing: the company logo.
- [ ] **Alert for a repeated diagnosis** (asked in the survey of the first demo, 2026-12-23): an employee with the same diagnosis more than twice in a short time. To define with the user: how many times, in how many days, and who sees it.
- [x] **Time zone**: the app runs in the time of Ecuador since 2026-12-24 (D-057).
- [ ] Use `PeriodBuckets` in the absences and vulnerability dashboards, which have their own copy of that logic.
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
- [x] **10 business-day deadline to notify IESS**, counting Ecuador holidays (`AccidentNotice` with `WorkingDays`, 2026-12-17).
- [ ] States: open, under investigation, closed, not applicable (no-injury incident), qualified by IESS. Partial: stages plus early closure with a reason (D-012). Summary: accidents this year, lost days, pending notices, open cases.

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
- [ ] **Annual Occupational Health Plan** (cross requirement T.1, not in Table 1; prototype `references/activities/cross_requirements/annual_health_plan/`). Decided 2026-12-17: **there are formats and we fill them in**, one of them `references/docs/2 Análisis y recopilación de información/2.3 Identificación y evaluación de riesgos para la ST/Formato_Evaluacion_Seguimiento_Promocion_y_Prevencion_SISAT_Comp_2.3d.docx` (and its `.xlsx`). The format made for the plan itself (found 2026-12-24) is `references/docs/Planes Anuales Salud Trabajo SISAT Categorias I a V AM 00004 2026.docx`, one template per category, with its Gantt in `references/docs/Cronogramas Maestros SISAT Categorias I a V AM 00004 2026.xlsx`; the 2.3.d one only covers section 4 (promotion and prevention). **PDF download done 2026-12-24** (D-067); pending: approval by the employer, T.1.1, T.1.2 and the warning. Art. 28: 8 minimum contents, **approved by the employer before 31 Dec of the prior year**; indicators T.1.1 (contents + approved on time) and T.1.2 (execution ≥ 90 %). Input: conclusions of the general diagnosis (1.b). Warning in "Today" while unapproved.
  - Data the template asks for and the system does not store (checked by Claude 2026-12-24 against the migrations and boards): risk level of the company, ACESS and SENESCYT registration of the physician (only one `professional_code`), nurse, psychologist and worker delegate or committee, yearly budget, target of each indicator, monthly schedule of the plan, approval and socialization of the plan, conditions outside work (category III up), operative or administrative area, shifts (category V). Physical and mental diagnoses (1.c, 1.d) are only attached files, so they give no totals.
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
  - [ ] **Hours worked** (cumulative and per employee): empty until it is stored. Decided 2026-12-17: supplied by each company (see "Hours worked" above); per-employee hours are not available. Frequency/severity indexes and the absenteeism rate depend on it.
- [ ] **Signing professionals** (proposal, awaiting approval)
  - Regulation (Agreement 00004-2026, art. 19): 1–99 workers (categories I–III) → periodic documented visits, at least 40 min per worker per month; 100+ (IV–V) → permanent staff, 8 h/day. 1–24 workers with low risk → exempt from SISAT (art. 25).
  - [ ] Table `professionals`: name, ID card, type (physician, psychologist, nursing, OSH technician), ACESS/SENESCYT or MDT registration, optional `user_id`. No `company_id`: an external physician may serve several companies.
  - [ ] Table `company_professional`: mode (visits or permanent), start/end dates, default flag.
  - [x] Legal representative: stored in `company_metadata`, key `ceo` (2026-12-16), not as `companies` columns.
  - [ ] When issuing a document, choose the signer and snapshot their data and the legal representative's, so old documents don't change.
  - Decided 2026-12-17: not a shared catalog. A company hires its own occupational physician, who may also happen to serve other companies (hence no `company_id` on `professionals`, the link is `company_professional`). Each company sees only the professionals linked to it. Signature: drawn on the pad (see "Signatures on documents").
  - Later: record visits and check the 40 monthly minutes per worker.
- [ ] **Signatures on documents** (decided 2026-12-17): the company has a **signature pad** (signing as on paper). Whenever a document needs it, the relevant party signs and the signature is **stamped on the PDF**; signatures are **never stored** in the database nor kept for reuse. FEMO is signed by the **employee (patient) and the physician**. The signed PDF itself is kept as a document (evidence).
  - The pad works as a mouse (user 2026-12-17): show a canvas, send the signature as an image to the controller, stamp it on the PDF. No vendor SDK.
  - A canvas dialog on PDF export; signed with mouse, finger or pen. Not legally binding: call it "Authorization" or "Acknowledgement", never "electronic signature" (legal validity in Ecuador needs an accredited certificate such as FirmaEC).
  - Flow: canvas → JPEG data URL sent with the request (D-032); Laravel checks it with `App\Rules\SignatureImage`; Blade inlines it with name, ID card and date; PDF stored with `store_document()`.
  - [x] React signature component (`components/signature/`, 2026-12-17): `devicePixelRatio` scaling, `touch-action: none`, Pointer Events, "Clear" button, no blank signatures, trim whitespace.
  - No `signatures` table and no signature log (decided 2026-12-17): who signed and when is deduced from other data (the document, its date, the employee and the professional).
  - [x] First use: worker signature on both FEMO PDFs (2026-12-17). The physician is pending (D-037).
  - [ ] Then: worker consents on tablet (`references/`: confidentiality agreement and health data authorization), report delivery receipts, training, drills.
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
  - [x] **Communication and training**: `risk-communication-worker` (workers board), `health-safety-training` (own table `trainings` since 2026-12-17). Module page with `module-summary`.
  - [x] **Preventive actions**: `hierarchy-risk-controls` (`components/sisat/hierarchy-risk-controls/`), `safety-plans` (step checklist). Module page.
    - [ ] Indicator 4.a.2 (risks reduced to tolerable): needs a risk reassessment record.
  - [x] **Work accidents**: `accident-investigation-procedure` (incident board). IESS notice deadline (10 working days) in `App\Support\AccidentNotice`, without holidays through `WorkingDays`. Module page.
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
- [ ] **FEMO** — occupational medical evaluation
  - Page `femo/form` (route `femo.form`), 7 steps following the official form (sections A–P + certificate).
  - System-computed fields (`fromSystem`) have no `name` and are not submitted; CIUO comes from the employee.
  - [x] Vital signs per evaluation (2026-12-15): weight and height required, blood type and laterality asked each time on purpose; validated by `FemoRequest`, stored in the PDF and `documents.snapshot`. Validation ranges await a physician's review.
  - [x] PDF: `FemoController::store` validates and fills `documents/femo-evaluation.blade.php` and `documents/femo-certificate.blade.php` (from `references/FORMULARIO EVALUACIONES OCUPACIONALES 2025 FINAL 2.xls`: A–P in 3 pages + certificate). Stored on the `local` disk as an employee document (keys `femo` and `femo_certificate`); data in `documents.snapshot`. Checks the employee's company (404). No request logging (health data). No logo yet.
  - [x] Form submits to `femo.store` from the last step; server errors show a list and jump to the first step with an error. `femo.form` checks the employee's company.
  - [ ] `App\Support\FemoCatalog` duplicates the lists in `femo-risk-factors.tsx` and `femo-physical-exam.tsx`; send them from the backend.
  - [ ] Blood type and laterality options duplicated in `femo/form.tsx`; `FemoRequest` already uses enums `BloodType`, `Laterality`. See "Options of the enums from PHP" in "Known bugs and debt".
  - [ ] Priority care: PDF uses groups valid on the care date; screen uses today's.
  - [ ] Store the priority-care groups of the care date in the snapshot too (today only in the PDF).
  - [x] Employee documents are listed in `employees/show` with a download link (route `document`).
  - [ ] Decide whether `FemoRequest` rejects gyneco-obstetric, pregnancy and breastfeeding data for men (today only hidden).
  - [x] **Needs a deeper review.** Replaced the `demo` data in `form.tsx` (2026-12-16): professional name and code from the logged-in user (`users.professional_code`, editable in profile settings), hire date from `employees.hired_at`, clinical history number = ID card, establishment = workspace (editable); institution and file number are typed by the physician.
  - [ ] Errors shown as a list, not next to each field.
  - [ ] Confirmation on cancel or save draft.
  - [x] Certificate generated from the evaluation (`documents/femo-certificate.blade.php`, no diagnoses). Saving returns a zip with both PDFs.
  - [ ] File names are in English (`certification-femo-…`, `evaluation-femo-…`) while the UI is Spanish: confirm with the user.
  - [ ] Existing databases may still hold documents with the old key `femo_document`, which is no longer in `Document::MEDICAL_KEYS` (security, deferred): migrate them to `femo` before production.

## Next work (D-055)

### Unify the interface with shadcn (D-056)
- [x] Every `rounded-*` depends on `--radius` (2026-12-23). Before, `rounded-xl`, `2xl`, `3xl`, `xs` and `rounded` were fixed.
- [x] Added without new dependencies: alert-dialog, tabs, progress, popover, empty, input-group, kbd, scroll-area, switch.
- [x] Moved: progress bars, delete confirmations (`ConfirmDeleteDialog`), keyboard hint.
- [x] Done 2026-12-24: search fields (`SearchField`, over `command`), dates (`DatePicker`, over `calendar`), plain buttons, labels and tables, fixed colors, `Empty`, `StatTile`, `SearchInput`, chart colors and bar corners from the theme.
- [ ] Data lists still made by hand (`<ul>` with borders): move to `Item` when touched.
- [x] `components/femo/femo-form-dialog.tsx`, which nothing used, deleted (user, 2026-12-25).
- [ ] Look with the user at the risk matrix with hazards and at the FEMO tables; not seen in a browser on 2026-12-24.
- [ ] The PDFs have their own colors: decide with the user whether they should follow the theme.
- Left out: the test pages `welcome_1` to `welcome_6`.

### File system
Reasons and options in D-042 (option C), D-046 and D-047.
- [x] Encryption in the app with `DOCUMENT_KEY`, every document (D-058, 2026-12-24).
- [ ] Settle with the user: who keeps the copies of the key; location of the bucket (another country is accepted, D-074), versioning and backups.
- [x] One key for every document, not one per company (user, 2026-12-25, D-072).
- [x] User's design of 2026-12-24 (D-059): `documents` with `company_id` and without `sha256`, plus `document_relationships`.
- [ ] SISAT formats common to every company: `documents.company_id` is required, so they need their own solution if they are ever uploaded.
- [x] Files with a random name, without extension nor folders, encrypted (D-059).
- [ ] Move the files to the bucket of Laravel Cloud (D-047), following `BUCKET.md`. Check there the large ZIPs against the HTTP timeout.
- [ ] Review `composer audit`: 37 advisories in 10 packages (seen 2026-12-24).
- [x] One single way to write and read files: `store_document()`, `put_document()` and `read_document()` (2026-12-24).
- [x] Integrity checked when a file is read (2026-12-24).
- [ ] Report of the documents whose file is missing.
- [ ] `process-mapping` and the step checklists accept any file type: limit it.
- [ ] Clears "Files at rest", "Files lost on redeploy" and the `sha256` leftovers below.

### Electronic signature
- **FirmaEC**: options, permission process, technical contract and open questions in `FIRMAEC.md` (2026-12-24). Only the decentralized mode or the desktop application are open to us. The user asked about signing with our own code (option D): possible, to be proved with a test that FirmaEC validates. Our own module was chosen (D-063).
- [x] Module that signs any PDF in the browser with a `.p12`, at `/electronic-signature` (D-063, 2026-12-24).
- [x] Decided (user, 2026-12-24): the `.p12` and its password are asked for on every signature, to prevent fraud (D-064).
- [x] Module complete (user, 2026-12-25, D-073). Nothing more is planned.
- [x] Open to every user, and the stamp goes where the user clicks on the preview of the page, remembered (user, 2026-12-26, D-075).
- [x] A PDF signed with the new stamp validated in FirmaEC (user, 2026-12-26).
- [ ] User: read the QR of the new stamp (1.5 cm) with a phone, on screen and printed.
- Known limits, for information: the stamp and the expiry use the date of the computer, one signature per PDF, no time stamp, revoked certificates are not detected. No lawyer has reviewed it.

### Uploads to the employee's record
- [x] Upload files from the employee's page, with a type and medical or not, so `read.medical-documents` applies (D-062, 2026-12-24).
- [ ] To decide (user or boss): whether an external FEMO counts as the yearly evaluation; it would need its aptitude.
- [ ] To decide (user): choose the absence an evidence belongs to.
- [ ] Correct the type or the date of an uploaded document: there is no way yet.
- [ ] PHP limits uploads to 2 MB by default (`upload_max_filesize`), below the 5 MB the forms accept: raise it on every machine and check it on the server.

### Logos on the generated documents
- [x] Our logo and the one of the company in the header of the documents (2026-12-24): `App\Support\DocumentLogos` and `documents/partials/`. Used in both FEMO PDFs, the dispensary report and the 93 templates not connected yet.
- [ ] Enable the GD extension of PHP on the other machines and check it on the server before the next deploy: it is required (`ext-gd` in `composer.json`).

## Known bugs and debt

- [ ] **Options of the enums from PHP, to review** (user's idea, 2026-12-26; left pending by the user). Some forms repeat by hand the values and labels of a PHP enum. One source of truth: the controller sends `{ value, label }`, as absences, risk matrices and dispensary already do.
  - Mirrors found: `Gender` (`employee-form-dialog.tsx`, `employees-filters.tsx`, `employees/dashboard/dashboard-filters.tsx`); `WorkAptitude`, `BloodType`, `Laterality` (`femo/form.tsx`); `EvaluationType` (`femo/form.tsx`, `sisat/general-diagnosis/types.ts`).
  - Proposed by Claude, not approved yet: a `HasOptions` trait with `options()`, only the lists each page uses (not shared in every page), a test per page and the rule in `CLAUDE.md`. Colors, icons and TypeScript types stay in the frontend; the big FEMO lists (`FemoCatalog`) go apart.
  - **Already out of step**: `fit_with_restrictions` is "Apto con limitaciones" in the FEMO form and "Apto con restricciones" in `WorkAptitude`. The stored value is the same. To decide which one, checking the official form and with a physician.
- [ ] **Update the PHP packages**: `composer audit` reports 37 advisories in 10 packages (seen 2026-12-24). After the demo of the 30th and before production.
- [ ] **Audit gaps**: not recorded are query-builder writes, DB cascades (deleting a company or employee removes children with no row each), role assignments (`model_has_roles` pivot) and anything run from console/seeders. Decide whether managers may see their company's log (it shows clinical values, e.g. FEMO snapshots).
- [ ] **Doctors: screen to link a doctor to a user** (create/edit `doctors`: id card, professional code, specialty, phone, email). Postponed by the user (2026-12-17); today doctors only come from `UsersSeeder`. When done, consider dropping `users.professional_code` and printing more doctor data on the FEMO.
- [ ] **FEMO diagnosis description comes from the browser** (security, deferred, 2026-12-18): the code is checked against `cies`, but the description travels in a hidden input and is stored as sent. Before production, take it from the catalog on the server.
- [ ] **Files at rest** (security, 2026-12-21; user decided they will be encrypted, D-046, by 2027-01-10): the user wants files named by their hash, without extension, in one folder per company, so a leaked bucket shows nothing recognizable. Claude's view: fine as an extra layer, but the type is read from the first bytes and an opened PDF shows everything. Real protection to decide before production: private bucket, short signed links or downloads only through the app, credentials limited to that bucket, encryption by the storage provider, and, if the health data calls for it, encrypting the content in the app with Laravel's `Crypt` (built in, no dependency; the key must be backed up apart from the bucket). Whether Ecuador's personal data law (LOPDP) requires encryption for health data: question for the user or the boss. Goes with D-042 option C.
- [ ] **Files lost on redeploy** (confirmed by the user on Laravel Cloud, 2026-12-21): the `local` disk is wiped, the database is not, so documents point to missing files. Production: our own bucket apart from the app (D-047); point the document disk there, move the existing files, and decide provider, region, backups and versioning.
- [ ] **Old diagnosis codes** (2026-12-18): absences saved before the ICD-10 catalog may hold codes not in it; editing one asks to choose a valid code. The 21 codes `CompanySeeder` uses all exist in the catalog (checked 2026-12-18).
- [x] **Absences for the `medical` role**: decided and done 2026-12-17 (read, store, update). Deleting is only for the super admin since the manager is read-only (D-048).

- **Observation (no fix needed, 2026-12-17): signatures travel without transparency.** The pad exports a JPEG on a white background (`SignaturePad::toDataUrl`, rule `SignatureImage`), so the stamped signature is a white rectangle, not a transparent stroke. It does not harm the process (the PDF signature cells are white). Reason: DomPDF needs the GD extension to embed a PNG with alpha, and GD is not installed. If that decision changes (GD available, or transparent signatures over a background or stamp), switch the canvas to PNG, drop the white fill and accept `image/png` in `SignatureImage`.

- [ ] **Before production: remove the local-environment bypass of `App\Rules\EcuadorianIdCard`** (every ID card passes when `APP_ENV=local`, so fake seeded data can be edited). The seeders generate invalid ID cards (`numerify`), which only works because of that bypass.

- [ ] **Theme-aware SVG company logo**: `AppLogoIcon` already shows `logo-color.svg` or `logo-white.svg` by theme (commit 4f7527b) and `public/logo.jpeg` is gone. Left: the checks below and the outdated "TEMPORARY" comment in `app-logo-icon.tsx`.
  - [x] SVG by theme, as image files. Original idea: put the SVG in `resources/js/components/app-logo-icon.tsx` with `fill="currentColor"` or CSS variables; if multicolor, a light and a dark version.
  - [ ] Check it in the sidebar (`app-logo.tsx`), mobile header, login, 403/404 and `welcome.tsx`. The colored square around the logo was removed in `app-logo.tsx` and `welcome.tsx`: decide whether it returns.
  - [ ] Favicon: restore `favicon.ico`, `favicon.svg`, `apple-touch-icon.png` in `app.blade.php` from the new logo (`favicon.svg` may use `prefers-color-scheme`).
  - [x] `public/logo.jpeg` deleted.
  - [ ] The FEMO PDF lacks a logo.
- [x] **Leftovers from the old unique `documents.sha256`**: gone with the column (D-059).
- [ ] **`risk-control-systems-followup` progress**: `RiskControlSystemsFollowup` counts the current month as due, the schedule totals don't. Decide which is right.
- [ ] To decide: the CIUO search offers all 4 levels; seeders assign only level 4. Restrict search and validation to level 4?
- [x] `EmployeeController::destroy` had no route; the method no longer exists.
- [ ] **User ↔ company assignment**
  - Done: roles per company with Spatie `teams` (`company_id`, `App\Support\CompanyTeamResolver`); `CurrentCompany::allowed()` = companies where the user has a role (all for `users.is_super_admin`), switching to a non-allowed one is 404. Roles `manager`, `monitor`, `medical` (`App\Enums\CompanyRole`, `RoleSeeder`); `User` helpers `hasRoleInCompany()`, `isSuperAdmin()`, `isManager()`, `isMonitor()`, `isMedical()`. Permission dictionary `config/segsa_permission.php` (`action.resource`), super admin passes everything (`Gate::before`), the UI gets `auth.permissions` (`useCan`, `ProtectedComponent`, `NavItem.permission`). Every `web.php` route has `permission:...` except `current-company.update` and personal settings.
  - Done: user CRUD at `/users` with companies and roles in one form (super admin → no roles; otherwise at least one company with at least one role). `User::companyRoles()` reads roles across companies. Routes need `read/store/update/destroy.users`, which no role has: only super admins manage users. Super admins cannot demote or delete themselves. Checking super admin wipes their company roles.
  - [ ] Confirm unrequested grants: `read.sisat` and `read.documents` for all three roles, `read.vulnerability-groups` for the physician.
  - [ ] Confirm that created users (or users whose email changes) are marked verified, or let them verify themselves.
  - [ ] Existing users without roles must get at least one company on their next edit.
  - [ ] To decide: allow users without companies (today the only way to revoke access is deleting the user).
  - [ ] Who may create, edit and delete companies (`CompanyController`): today anyone with the permission; the list shows all companies.
