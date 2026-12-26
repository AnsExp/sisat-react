# Agenda

What matters now. Read in full at the start of every session, so keep it short: details go to `BACKLOG.md`, reasons to `DECISIONS.md`, history to `JOURNAL.md`.

Updated: 2026-12-26

## 🚨 HIGH PRIORITY: Monday 2026-12-28, the bucket

**Claude: on 2026-12-28, open the first answer of the session with this, in capitals, before anything else** (asked by the user, 2026-12-25). Keep reminding until it is done, then delete this section.

- Create the Laravel Cloud account of the company, then the bucket (`BUCKET.md`, D-071). Only possible at the office: the credentials of the company are there.
- To settle that day: location of the bucket (it cannot be changed later), and who keeps the copies of `DOCUMENT_KEY`.
- Install `league/flysystem-aws-s3-v3` that same day, not before (approved by the user, 2026-12-25), to have the whole process clear in one go.
- **Do not close the personal account nor touch its environment before the 30th**: the demo lives there.

## Dates

- **2026-12-28** — bucket: see the section above.
- **2026-12-30** — second demo, to a different group: collect feedback again. **Frozen** (user, 2026-12-24): the version already online is the one shown, no redeploy. **To clarify in the presentation** (user): why we do not keep the electronic signature and password of the physicians; answer ready in `DEMO_SCENARIOS.md`.
- **After that feedback** — take the demo down from Laravel Cloud, database and files included.
- **2027-01-10 at the latest** — final document storage (D-042, D-046, D-047).

## Now

- **Bucket of Laravel Cloud: waits until Monday 2026-12-28** (user, 2026-12-25), all of it, phase 1 (code) included. Still the most important (user, 2026-12-24).
- **Documents, new tables** (D-059): done 2026-12-24; the user recreated the local database. The demo keeps the old code and tables. Any other machine needs `DOCUMENT_KEY` in its `.env` and `migrate:fresh --seed`.
- **Annual Occupational Health Plan**: the PDF download works (user, 2026-12-24, D-067).
- **Electronic signature: complete** (user, 2026-12-25, D-073); open to every role and the stamp placed with a click since 2026-12-26 (D-075).
- **Handbook** (`HANDBOOK.md`): the user still has to fill in who holds each account.

## Next work, in order of importance

User, 2026-12-23 (D-055). Goes before the rest of the development plan.

0. **Unify the views with shadcn** (D-056): done in general on 2026-12-24; small leftovers in `BACKLOG.md`. Next is the file system.
1. **File system** ("the heart of the system": evidence and reports need rigor and care): D-042 option C, D-046, D-047, by 2027-01-10. See "File system" in `BACKLOG.md`. Encryption with `DOCUMENT_KEY` done 2026-12-24 (D-058). **Set `DOCUMENT_KEY` on Laravel Cloud before the next deploy**, or nothing can be uploaded. `company_id` and the relations done the same day (D-059). Next: the bucket. One key for every document, not one per company (D-072).
2. **Electronic signature**: done, the module is complete as it is (D-063, D-073).
3. **Upload files directly to the employee's record**: done 2026-12-24 (D-062), questions open in `BACKLOG.md`.
4. **Logos on the generated documents**: done 2026-12-24.

## Development plan after the demos

User, 2026-12-21: development goes on whatever the demos say. Order proposed by Claude the same day, approved by the user. Details per item in `BACKLOG.md`.

1. **"Next work" above** (D-055): file system, electronic signature, uploads to the employee's record, logos.
2. **Small debt that FEMO needs**: diagnosis description taken from the catalog on the server; `FemoCatalog` and the blood type / laterality lists sent from the backend; errors next to each field.
3. **FEMO complete**: evaluation type (pre-employment, periodic, return, exit), states draft / signed / voided, physician signature (how it fits with the module, complete since D-073, is to be asked then) that makes it immutable, addendum instead of editing, numbered certificate, preload from the last evaluation. Then AUDIT and Fagerström screenings.
4. **Accidents and indicators**: full accident record (injuries, lost days), corrective actions with owner and deadline (5.a.3), optional due date on case boards (7.d.1, 9.h.1, 10.a.1), where hours worked are stored, IESS frequency and severity indexes with the formula shown.
5. **Company and professionals**: province and canton (confirmed by the boss), `professionals` + `company_professional`, choosing the signer of a document, worker record fields (shift, contract type), payroll import with `hired_at` and ID card check.
6. **Medical care**: dispensary (care, medicine kit with stock, sick leave becomes an absence), vulnerable group checkups and the disability quota, occupational disease deadlines with a working-day traffic light.
7. **Waiting on others, slot in when they answer**: PPE own table (user's migration), vaccination per vaccine (boss), IESS employer code (boss).
8. **Hardening before production** (see "Required before production"): clinical data separation on the server, LOPDP read audit, confidentiality agreement and data authorization, client data export.

Also pending: deeper reviews of the risk matrix, the worker list and the real data in the FEMO form.

## Waiting for

**The boss**
- Vaccination: one record per worker, or per worker and vaccine. In the first survey, 4 of 6 professionals prefer one per worker.
- IESS employer code in the company record.

**The user**
- Who holds the domain, the repository, the bucket (provider, region, account) and the database backups: section 7 of `HANDBOOK.md`.
- Reasons marked `not recorded` in `DECISIONS.md` that only the user knows.
- Bucket (`BUCKET.md`, table at the start): location and copies of the key.
- Trainings: the physician gives them (D-066). Does the safety monitor keep writing them, and does the activity change its person in charge?
- Whether the manager sees health data (diagnosis codes of the absences, medical activities of the SISAT).
- Dispensary: for the professional, one storeroom or several, who runs it, controlled medicines, a photo of the current notebook.
- Test rule proposed on 2026-12-18: related tests while working, full suite before calling any code change done. No answer yet.
- Who keeps the copies of the production `DOCUMENT_KEY` (user or boss), outside the server (D-046, D-058).
- PPE migration, which also settles PPE per type or per worker (D-025).
- Who sees the risk matrices: today monitor all, manager read-only, physician nothing.
- Whether managers may see their company's audit log (D-036).
- Grants I added unasked: `read.sisat` and `read.documents` for the three roles, `read.vulnerability-groups` for the physician.
- Absences: calendar days, whole days only, end date required, optional certificate.
- FEMO file names: in English today, while the interface is in Spanish.

**A physician**
- Name of the aptitude `fit_with_restrictions`: "Apto con limitaciones" or "Apto con restricciones" (see "Options of the enums from PHP" in `BACKLOG.md`).
- Validation ranges of the vital signs.

## Required before production

- [ ] `DOCUMENT_KEY` of its own on the server, with copies outside it (D-058).
- [ ] Automatic backups of the database and the files, and one rehearsed recovery.
- [ ] No demo users: `UsersSeeder` has passwords in Git.
- [ ] Clinical data separation enforced by the server (D-007).
- [ ] Remove the bypass of `EcuadorianIdCard` (at the official launch, D-041).
- [ ] Remove or skip `AuditLogSeeder`.
- [ ] **Document files in our own bucket**, apart from the app (D-047): the server disk is wiped on redeploy.
- [ ] **Move `fakerphp/faker` back to `require-dev`** (user, 2026-12-18, D-045): it was moved to `require` only so the demo seeders run on Laravel Cloud.
- [ ] Migrate documents with the old keys `femo_document` and `femo_evaluation` to `femo`, if any database keeps them: they would not count as medical.
- [ ] Medical and legal review.

## Estimate

Last revised 2026-12-16: 8–12 weeks for everything, 4–5 for a first production release. **Low confidence**: it extrapolates one very productive day and is not broken down by module. Redo it after the demos.
