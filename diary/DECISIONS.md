# Decisions

Why things are the way they are. One entry per decision, oldest first, with fixed fields so it can be searched by date, area, person or status.

- Never delete an entry. When a decision changes, set its status to `superseded by D-0XX` and add a new one.
- **Decided by**: `user`, `boss` or `claude` (mine, open to question). `not recorded` when the source does not say.
- **Why**: only reasons that were actually given. Otherwise `not recorded`; never guess.
- Entries D-001 to D-037 were rebuilt on 2026-12-18 from the old `TODO.md`, the git history and past conversations.

## D-001 | 2026-12-14 | Roles and permissions are per company
- **Status:** active
- **Area:** permissions
- **Decided by:** not recorded (commit 77f006c)
- **Why:** not recorded
- **Notes:** Spatie teams with `company_id`. Led to D-013.

## D-002 | 2026-12-15 | No `femo_evaluations` table; the evaluation lives in `documents.snapshot`
- **Status:** active
- **Area:** femo
- **Decided by:** not recorded
- **Why:** not recorded
- **Notes:** preload, addenda, coverage and pending lists must build on the snapshot.

## D-003 | 2026-12-15 | Vital signs belong to each FEMO evaluation, not to the employee
- **Status:** active
- **Area:** femo
- **Decided by:** not recorded
- **Why:** not recorded
- **Notes:** blood type and laterality are asked each time on purpose.

## D-004 | 2026-12-15 | `documents.sha256` is not unique
- **Status:** superseded by D-059 (the column no longer exists)
- **Area:** documents
- **Decided by:** not recorded
- **Why:** the same file may belong to several owners, with one copy on disk.

## D-005 | 2026-12-16 | The system is not sold; it belongs to our occupational health company
- **Status:** active
- **Area:** product
- **Decided by:** not recorded
- **Why:** our company loads and follows up the data of its client companies, unlike the Segsa demo, which is a product for sale.
- **Notes:** no public sign-up, plans or subscriptions. At contract end the data is exported and deleted, and its users lose access. The date is when it was written down; it may be older.

## D-006 | 2026-12-16 | No "center" tenant above the company
- **Status:** active
- **Area:** product, permissions
- **Decided by:** not recorded
- **Why:** not recorded

## D-007 | 2026-12-16 | Security is deferred to the end of development
- **Status:** active
- **Area:** security
- **Decided by:** user
- **Why:** build a product that looks functional first.
- **Notes:** must be done before production. Known gaps: `read.sisat-confidential` is never enforced; `AbsenceResource` returns `diagnosis_code` to the manager.

## D-008 | 2026-12-16 | Document files are never physically deleted, only their records
- **Status:** active
- **Area:** documents
- **Decided by:** user
- **Why:** the files are evidence.

## D-009 | 2026-12-16 | Dismissed employees are marked only with `fired_at`
- **Status:** active
- **Area:** employees
- **Decided by:** user
- **Why:** not recorded
- **Discarded:** soft deletes, used for a few hours the same day.

## D-010 | 2026-12-16 | The FEMO produces two PDFs: evaluation and certificate
- **Status:** active
- **Area:** femo
- **Decided by:** user
- **Why:** not recorded
- **Notes:** the evaluation is a medical document and the certificate is not. The certificate never shows diagnoses.

## D-011 | 2026-12-16 | An employee never evaluated is "pending", not "expired"
- **Status:** active
- **Area:** femo, dashboard
- **Decided by:** user
- **Why:** something that never existed cannot have expired.

## D-012 | 2026-12-16 | Accident cases can be closed early, with a reason, and reopened
- **Status:** active
- **Area:** accidents
- **Decided by:** user, choosing option B of three
- **Why:** cases that do not need the whole path (e.g. an incident without injury) could not be closed, and the reason was not recorded.
- **Discarded:** A, treating the last stage as the only closure (still no reason); C, replacing the stages with the demo's states (much rework for a similar result).
- **Notes:** "qualified by the IESS" needs the notice presented. Corrective actions with owner and deadline were left as a separate step.

## D-013 | 2026-12-16 | The super admin stays as the `users.is_super_admin` flag
- **Status:** active
- **Area:** permissions
- **Decided by:** user, who first questioned the column as redundant with a role and asked for options
- **Why:** roles are per company (D-001), and being super admin is a condition of the user in the whole system.
- **Discarded:** a global role with null company (fights Spatie teams: pivot primary key, nulls in Postgres, `hasRole` filters by current company); a "system" company (contradicts D-006); the role in every company (multiplies the data).

## D-014 | 2026-12-16 | Holidays may be global or of one company, one-off or yearly
- **Status:** active
- **Area:** holidays
- **Decided by:** user, who designed the model
- **Why:** companies have their own days (anniversary, internal events), and some dates repeat every year while others are passing.
- **Discarded:** my proposal of a single calendar for the whole system.
- **Notes:** the calendar matters because without it legal deadlines fell earlier than they should. D-014 to D-016 were made late at night; the journal lists them under 2026-12-17.

## D-015 | 2026-12-16 | Global holidays are reserved to us and loaded only by `HolidaySeeder`
- **Status:** active
- **Area:** holidays
- **Decided by:** user
- **Why:** those dates barely change, so a screen for them is not useful yet.
- **Notes:** not even the super admin edits them from the page. Another way to register them is a low-priority item in the backlog.

## D-016 | 2026-12-16 | Only one holiday per day, counting global and own ones
- **Status:** active
- **Area:** holidays
- **Decided by:** user
- **Why:** not recorded (given as a business rule)

## D-017 | 2026-12-17 | The welcome page is one of six at random on each load
- **Status:** active
- **Area:** ui
- **Decided by:** boss
- **Why:** all six proposals were liked.
- **Discarded:** choosing one and deleting the rest, the previous plan.

## D-018 | 2026-12-17 | The Annual Occupational Health Plan fills in existing formats, and waits
- **Status:** active
- **Area:** annual plan
- **Decided by:** boss (formats), user (wait for instructions)
- **Why:** the formats already exist; the user will give specific instructions first.
- **Notes:** the wait is over, the plan was built on 2026-12-24 (D-067). Filling in the formats still holds.

## D-019 | 2026-12-17 | The company record gets province and canton/city
- **Status:** active, not implemented
- **Area:** companies
- **Decided by:** boss
- **Why:** not recorded
- **Notes:** the IESS employer code is not confirmed.

## D-020 | 2026-12-17 | The next FEMO is always one year after the last
- **Status:** active
- **Area:** femo
- **Decided by:** boss
- **Why:** legal minimum of one year.
- **Discarded:** letting the physician set another interval, as in the demo.

## D-021 | 2026-12-17 | Signatures are drawn on the company's pad, stamped on the PDF and never stored
- **Status:** active, amended by D-037 for the physician
- **Area:** signatures
- **Decided by:** boss
- **Why:** signing works as on paper; the signed PDF is the evidence.
- **Notes:** the FEMO is signed by employee and physician. The pad works as a mouse, so no vendor SDK. A drawn signature is not legally an "electronic signature".

## D-022 | 2026-12-17 | No `signatures` table and no signature log
- **Status:** active
- **Area:** signatures
- **Decided by:** not recorded (same-day follow-up of D-021)
- **Why:** who signed and when is deduced from the document, its date, the employee and the professional.
- **Discarded:** my proposal of a `signatures` table with hash, IP and date.

## D-023 | 2026-12-17 | SISAT event activities without cases count as 100 %
- **Status:** active
- **Area:** sisat
- **Decided by:** boss
- **Why:** having no accidents or diseases is not non-compliance.
- **Notes:** work-to-do boards (8.c, 10.a, 10.f) stay at 0 % when empty.

## D-024 | 2026-12-17 | Each company supplies its hours worked, per year
- **Status:** active, not implemented
- **Area:** indicators
- **Decided by:** boss
- **Why:** not recorded
- **Discarded:** a biometric clock; computing scheduled hours (workers × 8 h × working days), as the demo does.
- **Notes:** where to store it is open, most likely `company_metadata`.

## D-025 | 2026-12-17 | Training and PPE get their own tables; the user designs the migrations
- **Status:** active (training done, PPE waits for the migration)
- **Area:** training, ppe
- **Decided by:** boss (tables), user (writes the migrations)
- **Why:** not recorded

## D-026 | 2026-12-17 | Professionals are not a shared catalog
- **Status:** active
- **Area:** professionals
- **Decided by:** not recorded
- **Why:** each company hires its own physician, who may also happen to serve others. Each company sees only those linked to it.

## D-027 | 2026-12-17 | Annual validity of documents and training stays as it is for now
- **Status:** active, provisional
- **Area:** sisat
- **Decided by:** user
- **Why:** still to be defined.
- **Notes:** I recommended that documents over 12 months (6.a.1) and training of previous years (6.d.1) expire.

## D-028 | 2026-12-17 | The "open accidents" card shows only the total and the count per type
- **Status:** active
- **Area:** dashboard
- **Decided by:** user
- **Why:** the activity panel holds the other details.

## D-029 | 2026-12-17 | For the December demos, medical activities go first and security ones later
- **Status:** active
- **Area:** planning
- **Decided by:** not recorded
- **Why:** not recorded
- **Notes:** demos on 2026-12-23 and 2026-12-30, each with a group of professionals who will give feedback.

## D-030 | 2026-12-17 | Every role sees the dashboard
- **Status:** active
- **Area:** permissions
- **Decided by:** user
- **Why:** login leads to the dashboard, and physicians and monitors got a 403.

## D-031 | 2026-12-17 | The `medical` role reads, registers and edits absences; only the manager deletes them
- **Status:** active for the `medical` role; the second half is superseded by D-048: only the super admin deletes them
- **Area:** permissions, absences
- **Decided by:** not recorded
- **Why:** not recorded

## D-032 | 2026-12-17 | Own signature canvas, sent as JPEG
- **Status:** active
- **Area:** signatures
- **Decided by:** claude
- **Why:** no new dependency; DomPDF needs the GD extension for transparent PNG, and GD is not installed.
- **Discarded:** the `signature_pad` library; PNG.

## D-033 | 2026-12-17 | Old training rows in `sisat_results` are not migrated
- **Status:** active
- **Area:** training
- **Decided by:** not recorded
- **Why:** there is no production yet.

## D-034 | 2026-12-17 | In the demo each professional gets a user and may do anything
- **Status:** active, only for the demos
- **Area:** demo
- **Decided by:** user
- **Why:** it is test data.
- **Notes:** the user will load the real companies, without their staff or progress.

## D-035 | 2026-12-17 | The FEMO takes the professional from the signed-in user's doctor record
- **Status:** active
- **Area:** femo, professionals
- **Decided by:** user (created `doctors`)
- **Why:** not recorded
- **Notes:** users without one type their data by hand, an accepted risk. The user postponed the screen that links doctors and users.

## D-036 | 2026-12-17 | Only super admins see the audit log
- **Status:** active, to review
- **Area:** audit
- **Decided by:** not recorded
- **Why:** not recorded
- **Notes:** open question: may managers see their company's log? It shows clinical values.

## D-037 | 2026-12-17 | The physician will sign digitally later (`.p12`)
- **Status:** active, not implemented
- **Area:** signatures, femo
- **Decided by:** not recorded
- **Why:** not recorded
- **Notes:** amends D-021. For now only the worker signs on the pad.

## D-038 | 2026-12-18 | `CLAUDE.md` goes into Git
- **Status:** active
- **Area:** process
- **Decided by:** user, who removed it from `.gitignore`
- **Why:** I recommended it because the user works on more than one machine and the original file was missing on this one.

## D-039 | 2026-12-18 | The diary is Claude's and is split into four Markdown files
- **Status:** active
- **Area:** process
- **Decided by:** user (ownership and purpose), claude (format, approved by the user)
- **Why:** the user wants to be able to ask when and why something was decided. `TODO.md` mixed current work, decisions and history.
- **Discarded:** a single file; JSONL, better for programs than for reasoning read as text.

## D-040 | 2026-12-18 | The demo is hosted on the user's personal Laravel Cloud account
- **Status:** active, temporary: it is taken down after the feedback
- **Area:** demo
- **Decided by:** user
- **Why:** so the professionals can try it themselves.
- **Discarded:** running it on a local PC through a Cloudflare tunnel, the plan of 2026-12-17 (with Laravel Herd to serve several people at once).
- **Notes:** personal account, not the company's.

## D-041 | 2026-12-18 | Invalid ID cards are accepted until the official launch
- **Status:** active, temporary
- **Area:** employees, demo
- **Decided by:** user
- **Why:** the demo works with made-up people; it is for feedback, not a launch.
- **Discarded:** my proposal of making the seeders generate valid ID cards before the demo.

## D-042 | 2026-12-18 | Document storage stays as it is; review after New Year
- **Status:** superseded by D-059
- **Area:** documents
- **Decided by:** user
- **Why:** there is no time to change it before the demos.
- **The problem:** `Document::visibleIn` finds the company by asking model by model; every new owner model must be added there or its documents cannot be downloaded.
- **Options on the table:**
  - A (my preference): add `company_id` to `documents`. Small, solves today's problem, helps exporting a client's data.
  - B (the user's idea, adjusted): a `files` table (path, unique hash), with `documents` as the relation (company, entity, name, key, date, snapshot).
- **Agreed while reasoning:** same hash means same file, so sharing one copy between companies leaks nothing (user). The company cannot be a single field next to the hash, because two companies may upload the same file; it goes in the relation.
- **Take care of:** SISAT formats have no company and must be told apart explicitly; `AbsenceRequest` rejects a file that exists in any company, which goes against sharing.
- **2026-12-21, option C (user's idea, "only a possible solution"):** drop `visibleIn`; each document gets a UUID used in the download link; files are stored in one folder per company; a download is allowed only if the file is in the current company's folder. Claude's opinion: yes to the UUID and the per-company folder (they make exporting and deleting a client's data at contract end easy, and copies are no longer shared between companies); but authorize with a `company_id` column on `documents` (option A) instead of checking the path, and let the folder follow from that column. The medical-key filter stays, and SISAT formats still need their own folder and rule. Still for after the demos.

## D-043 | 2026-12-18 | Import all ICD-10 codes for diagnoses before the demo
- **Status:** active
- **Area:** FEMO, diagnoses
- **Decided by:** user
- **What:** the full ICD-10 catalog is imported today, after the demo walkthrough is finished. Scenario 2 (FEMO) is checked again afterwards.
- **Replaces:** the agenda note that left ICD-10 search for after the demo (it was Claude's note, not a decision).
- **Why:** not recorded.
- **Starting point:** `references/cie-10-clean.json` (11,038 codes, Spanish descriptions, codes without the dot: `J069`, while the app writes `J06.9`). Nothing uses it yet.
- **Agreed 2026-12-18 (user):** used in FEMO and absences; the code must exist in the catalog (picked from a search, description filled in). The user made the model, migration and seeder (`cies`); Claude did the search and the forms. Claude changed the seeder to store codes with the dot (`J06.9`, as the app writes them) and to skip the 60 chapter ranges (`C00-C14`), which are not diagnoses.

## D-044 | 2026-12-18 | Real client companies with random staff for the demo
- **Status:** active
- **Area:** seeders, demo
- **Decided by:** user
- **What:** the demo uses the 13 real client companies (name, RUC, CIIU, address); their employees stay random until each company trusts us with its data after seeing the system. The 3 real professionals get accounts with the medical role in the companies they serve.
- **Passwords:** the user first asked for each professional's ID card as password, written in the seeder. Claude pointed out that it would put ID cards and working credentials in Git for a public site. The user chose random passwords, then asked for them to be written in the seeder (fixed, not the ID card) so they can be copied and handed out; a password printed once by the seeder could not be shared. Emails use the `segsasas.test` domain (user). Accepted risk: anyone with access to the repository has these accesses while the demo is online.
- **Left out:** legal representatives (not needed by the system) and the professionals' ID cards and phones (they type their professional data in the FEMO form, as `medico6` does).
- **Replaces:** the agenda note "real companies loaded by the user, without staff or progress".

## D-045 | 2026-12-18 | Faker in the normal dependencies while the demo lasts
- **Status:** active, temporary: undo before production
- **Area:** dependencies, deploy
- **Decided by:** user
- **Why:** Laravel Cloud installs with `composer install --no-dev`, so `db:seed` failed with `fake()` undefined; the demo seeders need Faker for the random staff.
- **Discarded:** changing the build command on Laravel Cloud to install the dev dependencies (installs Pest, Pint and the rest on the server, and depends on a setting to remember).
- **Undo:** move `fakerphp/faker` back to `require-dev` when going to production (user's reminder).
- **Note:** `composer require` runs `boost:update`, which rewrote `CLAUDE.md`; it was reverted and the move was made by hand with `composer update fakerphp/faker --no-scripts`.


## D-046 | 2026-12-21 | Document files will be encrypted
- **Status:** active, not implemented: part of defining the final document storage (D-042)
- **Area:** documents, security
- **Decided by:** user
- **What:** document files are encrypted at rest. Settled together with the rest of the final structure (D-042 option C: UUID per document, one folder per company, file named by hash without extension).
- **Why:** security (user). Naming files by hash only hides them; it does not protect the content.
- **When:** after the first or second demo, by 2027-01-10 at the latest (user).
- **2026-12-21 (user):** confirmed that files will be encrypted; the user does not know how yet and asked Claude. Claude proposed encrypting in the app with a key of its own, apart from `APP_KEY` (see the journal of that day). Waiting for the user's choice.
- **Open:** whether the storage provider's encryption is enough or the content is encrypted in the app (Laravel `Crypt`, no dependency; key backed up apart from the bucket); which documents (all or medical only); what the LOPDP requires.

## D-047 | 2026-12-21 | Production files live in our own bucket, apart from the app
- **Status:** active, not implemented: part of the final document storage (D-042, D-046)
- **Area:** documents, deploy
- **Decided by:** user
- **What:** in production, document files go to a bucket of our own, kept well apart from the application, never to the app server's disk.
- **Why:** confirmed by the user on Laravel Cloud: a redeploy wipes the `local` disk while the database stays, so `documents` rows point to files that no longer exist. Files are evidence (`CLAUDE.md`), so losing them is not acceptable.
- **For the demo:** left as it is (user): losing files there does no harm.
- **Open:** provider and region (where the health data may be stored, LOPDP), who owns the account, backups and versioning of the bucket.
- **2026-12-21 (user):** the bucket is already bought; it is connected after the demos.
- **2026-12-24 (user):** it will be the bucket of Laravel Cloud, and it is the most important work now. Guide in `BUCKET.md`. Account: D-071.
- **2026-12-25 (user):** the data may be stored in another country: D-074.

## D-048 | 2026-12-23 | The manager role is read-only: sees everything, registers nothing
- **Status:** active, implemented 2026-12-24, when the user confirmed it: the earlier write access was a communication error
- **Area:** permissions
- **Decided by:** user (whether it comes from the boss: not recorded)
- **Why:** not recorded
- **What:** the manager cannot change anything of the company, only view it.
- **Consequence:** company info, workspaces, positions, employees (create, edit, dismiss, import), holidays and deleting absences were granted only to the manager, so without a new owner only the super admin can do them. Changes the second half of D-031 (only the manager deletes absences).
- **Meanwhile:** only the super admin does those tasks.
- **Open:** employees answered by D-065, the rest stays with the super admin meanwhile; whether "everything" includes health data (diagnoses, FEMO, dispensary visits). Claude recommends that it does not.

## D-049 | 2026-12-23 | Morbidity comes only from the dispensary; its report is one printed sheet for the manager
- **Status:** active, not implemented
- **Area:** dispensary
- **Decided by:** user
- **Why:** the sheet is printed to be handed to the manager. Reason for leaving FEMO diagnoses out: not recorded.
- **What:** FEMO diagnoses do not count as morbidity.

## D-050 | 2026-12-23 | Medicines: one kit per medication and presentation, with its kardex
- **Status:** active, implemented
- **Area:** dispensary
- **Decided by:** user (models, incomes, adjustments for counting mistakes, kardex)
- **Why:** record the medicines of the storeroom, needed next to the visits.
- **What Claude added to the user's models:** `company_id` (company isolation), `user_id`, `balance`, type `adjustment`, signed `quantity`; stock starts at 0; foreign key cascades instead of `nullOnDelete` on a required column. Movements are never edited or deleted.
- **Left out:** batches and expiry dates (Claude had proposed them; the user's models do not have them).

## D-051 | 2026-12-23 | Dispensary cares do not store who attended
- **Status:** active
- **Area:** dispensary
- **Decided by:** user
- **Why:** it does not matter who attends, everything adds up to the company; to know who did it there is the audit module.
- **Discarded:** a `user_id` in `dispensary_cares` (proposed by Claude).

## D-052 | 2026-12-23 | A care keeps its own copy of the medications handed out, as JSON
- **Status:** active, implemented
- **Area:** dispensary
- **Decided by:** user (`instructions` and `medications` columns, JSON, stock taken out as they are used)
- **Why:** the medications of a care are not used in calculations, and the care must always show the version handed out, even if the medication is updated later.
- **What Claude added:** each item is `medical_kit_id`, `medication`, `presentation`, `unit`, `quantity`, copied by the server. Editing a care moves only the difference; what is removed, or a deleted care, goes back to the stock as an adjustment, not an income (confirmed by the user the same day). The kardex notes carry the care number and never the employee, because the manager reads the kardex.
- **Migration:** the user had added the columns to the original migration; Claude moved them to a new one, because the original was already pushed and run, so `migrate` would have skipped them.
- **Discarded:** a table linking cares and medications.

## D-053 | 2026-12-23 | The dispensary PDF never names the employees
- **Status:** active, implemented
- **Area:** dispensary
- **Decided by:** user (proposed by Claude)
- **Why:** the sheet is handed to the manager (D-049), and diagnoses are health data.
- **What:** only totals; the ranking of employees with more cares stays on the screen, for the medical role.
- **Known limit:** in a small company a diagnosis with a single employee may still point to someone.

## D-054 | 2026-12-23 | The medical kit does not record batches nor expiry dates
- **Status:** active
- **Area:** dispensary
- **Decided by:** user
- **Why:** it only matters to know how much is available.
- **Notes:** confirms what D-050 left out. A wrong quantity is corrected with an adjustment, which stays in the kardex.

## D-055 | 2026-12-23 | Next work: file system, electronic signature, employee uploads, logos
- **Status:** active
- **Area:** process, documents, signatures
- **Decided by:** user
- **Why:** files are the heart of the system and still have many gaps; evidence and reports must be treated with rigor and care. The electronic signature is equally important.
- **What:** in this order of importance: 1) file system, 2) electronic signature of the important documents, 3) uploading files directly to the employee's record, 4) company logos on the generated documents. Goes before the rest of the development plan of 2026-12-21.
- **Notes:** the user wrote that the system must "print electronically" the important documents; Claude understood "sign".

## D-056 | 2026-12-23 | The interface is always built with shadcn components
- **Status:** active, in progress
- **Area:** frontend
- **Decided by:** user
- **Why:** it makes restyling easy: to have straight corners tomorrow it must be enough to change one parameter, and every view stays coherent.
- **What:** components from the shadcn catalog, adding the missing ones; nothing made by hand when the catalog has it. The style lives in the theme (`app.css`).
- **Limit:** `rounded-full` (avatars, badges, progress bars) does not depend on `--radius`, as in shadcn itself.

## D-057 | 2026-12-24 | The application runs in the time zone of Ecuador
- **Status:** active
- **Area:** whole system
- **Decided by:** user (asked to fix it first); the approach is Claude's
- **Why:** in UTC, from 19:00 in Ecuador `today()` was already tomorrow: default periods, "not in the future" validations, deadlines and dates printed on documents.
- **What:** `config/app.php` uses `America/Guayaquil`, fixed and not from `.env`, because the stored timestamps depend on it. A migration converts the moments already stored (minus five hours). `hired_at`, `fired_at` and any timestamp at exactly 00:00:00 are plain dates and are not touched.
- **Discarded:** keeping UTC and converting on each use: about 60 places, easy to forget one.
- **Limit:** the Galapagos (UTC-6) use the mainland time.

## D-058 | 2026-12-24 | Document files are encrypted in the app with DOCUMENT_KEY
- **Status:** active; first step of D-046, implemented
- **Area:** documents, security
- **Decided by:** user (encrypt in the app, `DOCUMENT_KEY` in the environment file, used by the helpers that save and read); algorithm and format by Claude
- **Why:** security (D-046). A key apart from `APP_KEY`, so either can change without the other.
- **What:** `store_document()` / `put_document()` encrypt with AES-256-GCM (`App\Support\DocumentCipher`); `read_document()` decrypts and checks the `sha256` of the original. Files saved before are still read as they are. Company logos are not encrypted: they are shown with a signed URL.
- **Next, proposed by Claude and accepted by the user in general terms:** one key per company, wrapped by this one, when `documents` has `company_id`. The format has a version byte for that.
- **2026-12-25:** the key per company is discarded, superseded by D-072.
- **Open:** who keeps the copies of the production key; encrypting the files already saved; `documents.snapshot`, still in plain text.

## D-059 | 2026-12-24 | A document belongs to a company and is related to any number of records
- **Status:** active
- **Area:** documents
- **Decided by:** user (tables, models, no `sha256`, what the helpers return); the details marked below by Claude
- **Why:** less work to know whether a document belongs to a company, and less coupling (user).
- **What:** `documents` has `company_id`, `key`, `snapshot`, `filename` and `filepath`; `document_relationships` relates it to its owners (polymorphic). `store_document()` returns the `Document`, `read_document()` an array with `filename` and `content`.
- **Details by Claude:** the file is named with a random uuid, without extension nor folder (user, same day: a folder per company is not needed, since `company_id` already tells the company), and its encryption is tied to that path, so without the hash a file replaced by another is still refused. The download link uses the document id. The JSON of the SISAT activities keeps `{id, filename}`. Removing an owner deletes the record only if it was the last one, never the file. Files that are not encrypted are no longer read.
- **Consequences:** `company_id` is required, so the SISAT formats common to every company have no place yet (none existed). The same file can be attached to another absence. The "Firma de seguridad" column of the diagnoses, which showed the hash, is gone.
- **Data:** the user edited the original migration, so an existing database needs `migrate:fresh --seed`.
- **`snapshot` stays** in `documents` (D-002 remains), in plain text.
- **FEMO** (user, 2026-12-24): the evaluation is saved as a normal document, with the key `femo` (before, `femo_evaluation`). The certificate keeps `femo_certificate` (Claude): the key decides who can open it, and the manager may open only the certificate.

## D-060 | 2026-12-24 | The seeders share one sample document
- **Status:** active
- **Area:** seeders, documents
- **Decided by:** user
- **Why:** it is a testing stage and the seeders created about 7,000 documents; the new relations allow reusing one (user).
- **What:** `SharesSampleDocument` keeps one file and one document per company (a document belongs to one company), attached to every SISAT evidence and training. FEMO and diagnoses keep a row per employee with that same file, because the key, the date and the snapshot of the row decide who opens it and whether it is current (Claude).
- **Consequence:** several documents may point to the same file. It does no harm: files are never deleted.

## D-061 | 2026-12-24 | One migration per table while there is no production
- **Status:** active until production
- **Area:** database
- **Decided by:** user (does not like several migrations when one gives the same result)
- **What:** a change to a table goes in the migration that creates it, and the database is recreated. Seven migrations were merged or removed; the schema was compared before and after on Postgres and is the same.
- **Removed too:** the conversion of the timestamps to the time of Ecuador (D-057), which does nothing on a new database. It is in Git, commit `f92e5b0`.
- **Limit (Claude):** once there is real data, changes need new migrations again: an edited one does not run where it already ran.

## D-062 | 2026-12-24 | Documents uploaded from the page of the employee, with a type
- **Status:** active; the points marked as Claude's are open to change
- **Area:** employees, documents
- **Decided by:** user (a form on the employee's page that asks for the type: external FEMO, evidence of absence, etc.)
- **What:** `EmployeeDocumentType` is the key of the document; the date written on it goes in `snapshot.date`. Permission `store.employee-documents` (manager and medical).
- **Claude's choices:** the list of types; medical types need `read.medical-documents`, except the evidence of an absence, which follows `store.absences` as its form does; the employee's page and history no longer list the documents the user cannot open, because a file name can reveal health data.
- **Open (user or boss):** an external FEMO is only filed. It has its own key and does not count as the yearly evaluation nor change the aptitude. The evidence of absence is attached to the employee, not to one absence.

## D-063 | 2026-12-24 | Electronic signature: try our own module, inside SISAT
- **Status:** active. The user tested it on 2026-12-24, reported it a success and had it merged into `main`
- **Area:** electronic signature
- **Decided by:** user
- **What:** SISAT signs PDF files in PAdES format with the `.p12` of the signer; it does not issue certificates nor validate signatures, which is left to the official body. A separate module with its own page, in its own branch: merged if FirmaEC accepts what it signs, deleted if not. The user does the test with a real certificate.
- **Why:** not to depend on another program (user). The centralized FirmaEC is only for the Executive branch, and the decentralized one needs our own Java server registered by MINTEL.
- **How (Claude):** it signs in the browser, so the certificate and its password never reach the server: article 15 of the law asks for the exclusive control of the signer.
- **Pending:** a lawyer should confirm it. Options, law and sources in `FIRMAEC.md`.

## D-064 | 2026-12-24 | The certificate and its password are asked for on every signature
- **Status:** active
- **Area:** electronic signature
- **Decided by:** user
- **Why:** to prevent fraud (user).
- **Discarded:** remembering the certificate while the page is open; keeping the `.p12` encrypted in the server.

## D-065 | 2026-12-24 | Only our company loads the data of the employees
- **Status:** active, implemented: only the super admin has the permissions
- **Area:** permissions, employees, data protection
- **Decided by:** boss (told by the user)
- **What:** when a client company hires someone, it gives us the data and we create the record. The manager does not load it.
- **Why:** the data protection law, according to the boss, and more control over the data of the workers. The user accepts that it means more work for us.
- **Consequence:** answers who takes over the employees in D-048. The `medical` role does not get those permissions, which Claude had proposed.
- **Who:** only the user and the boss are super admins, and it stays that way for now (user, 2026-12-24). A role for our staff without clinical data, proposed by Claude, was left out.
- **Format:** the clients send the data as CSV (user), which the import already reads.
- **Open:** a lawyer should confirm what the law asks for, contract with the client included.

## D-066 | 2026-12-24 | The occupational physician gives the trainings
- **Status:** active; the physician already had the permissions
- **Area:** trainings, permissions
- **Decided by:** user
- **Why:** not recorded
- **Open:** the SISAT activity (3.b) still names the safety monitor as the person in charge, who keeps the access too.

## D-067 | 2026-12-24 | The annual plan is a PDF filled in from the system
- **Status:** active
- **Area:** annual plan
- **Decided by:** not recorded (rebuilt from the code; the session that built it left no notes)
- **What:** `/info/annual-plan` fills in the format of the category of the company (`config/annual_plan.php`). What the system does not know is left blank. From October on it is the plan of the next year (art. 28).
- **Who:** the manager and, asked by the user on 2026-12-24, the physician, with `read.annual-plan`; not the monitor. The button is in `/info` and `/sisat`.
- **Privacy:** it names no employee, and health figures of groups with less than 3 people are not shown.
- **Category:** high risk companies with less than 50 workers follow category III (Acuerdo 00004-2026, art. 16, as cited in the code). Only the annual plan uses `CompanyCategory::fromCompany`. Confirmed by the user on 2026-12-24.
- **Why:** not recorded

## D-068 | 2026-12-24 | Physicians first, safety engineers later
- **Status:** active
- **Area:** product
- **Decided by:** user
- **What:** the work focuses on the medical functions; later on, safety engineers will be encouraged to use the same system.
- **Why:** the first users will be physicians.
- **Consequence:** the safety functions already built stay and keep working.
- **Open:** when the safety stage starts, and what the engineers need.

## D-069 | 2026-12-24 | The SISAT activities are locked by role
- **Status:** active
- **Area:** sisat, permissions
- **Decided by:** user
- **What:** each role opens and records the activities it is in charge of, and only reads the ones it supports. The same for the physician and the safety monitor.
- **Why:** not recorded
- **How (Claude):** an activity where the role is neither is locked: 403, shown without link in the SISAT page, out of the quick search and the pending list, and its evidence is not downloaded. Its name and progress stay visible. Today it only happens to the monitor, with 18 medical activities without support.
- **Unchanged:** the manager reads them all (D-048) and the super admin does everything.
- **Exception kept:** the trainings (3.b) are recorded by both roles, because the physician gives them (D-066) though the safety monitor is in charge.
- **Answered by D-070:** the monitor no longer supports `vulnerable-groups-followup`.

## D-070 | 2026-12-24 | The vulnerable groups are only for the physicians
- **Status:** active, implemented
- **Area:** vulnerable groups, sisat, dashboard, permissions
- **Decided by:** user
- **Why:** not recorded
- **What:** the safety monitor sees nothing of the vulnerable groups. The trainings stay recorded by both roles, as D-069 says (confirmed by the user the same day).
- **How (Claude):** `vulnerable-groups-followup` has no supporting staff any more, so it is locked for the monitor. The dashboard does not send the monitor the groups nor their pending conditions, which carried names.
- **The manager keeps its read access** (user, 2026-12-24, asked by Claude): the SISAT activity, the dashboard and the page of the employee stay as they were.

## D-071 | 2026-12-25 | Laravel Cloud moves to an account of the company
- **Status:** active, not implemented; planned for 2026-12-28
- **Area:** deploy, documents
- **Decided by:** user
- **What:** a Laravel Cloud account in the name of the company, with the bucket of Laravel Cloud itself (D-047). The user stops using the personal one (D-040).
- **Why:** not recorded
- **Take care of (Claude):** the demo of 2026-12-30 runs in the personal account, so that one is closed only after the demo and its feedback.

## D-072 | 2026-12-25 | One key for every document
- **Status:** active, implemented (it is what D-058 already does)
- **Area:** documents, security
- **Decided by:** user
- **What:** every document is encrypted with the same `DOCUMENT_KEY`. There will be no key per company.
- **Why:** not recorded
- **Discarded:** one key per company, wrapped by `DOCUMENT_KEY`, proposed by Claude in D-058.

## D-073 | 2026-12-25 | The electronic signature module is complete
- **Status:** active
- **Area:** electronic signature
- **Decided by:** user
- **What:** the module of `/electronic-signature` (D-063, D-064) is complete as it is. What was left in the backlog is no longer planned: signing the documents of the system from their own page, several signatures in one PDF, date of the server.
- **Why:** not recorded
- **How Claude read it:** the user said "el módulo de firma electrónica queda completo"; closing those leftovers is Claude's reading of it. Its known limits stay written in `BACKLOG.md`.

## D-074 | 2026-12-25 | The documents are stored in the bucket of Laravel Cloud, even in another country
- **Status:** active, not implemented (D-047, D-071)
- **Area:** documents, legal
- **Decided by:** user
- **What:** the files go to the bucket of Laravel Cloud, whatever the country or continent.
- **Why (user):** the law does not forbid storing data in another country; it asks us for security so that no third party can access them.
- **Observation (Claude, from memory, not checked):** the LOPDP has rules of its own for international transfers of data, so it may ask for more than security. For the legal review already required before production; it does not stop the bucket.

## D-075 | 2026-12-26 | The electronic signature is for every user, without a permission
- **Status:** active, implemented. Amends D-063 and D-073
- **Area:** electronic signature, permissions
- **Decided by:** user
- **What:** any user of the system opens `/electronic-signature`, whatever their role; the permission `sign.documents` is gone. They still need to be logged in and to belong to a company. The position of the stamp is chosen by clicking on the page instead of from a list, and the last one is remembered in the browser (`localStorage`).
- **Why (user):** it is a useful tool for everyone, a sort of privilege for our users; choosing the position from a text list is tedious.
- **How (Claude):** the stamp goes where the user clicks on the page (user, same day; it replaced a grid of nine points, never committed), and the arrow keys move it too. The manager stays read-only (D-048): signing sends and stores nothing in the server. The page is drawn in the browser with `pdfjs-dist` (idea of the user, who approved the dependency the same day), with a box of the real size of the stamp. It replaced a portrait or landscape switch, never committed. The user may take the preview out if people do not like it.
