# Agenda

What matters now. Read in full at the start of every session, so keep it short: details go to `BACKLOG.md`, reasons to `DECISIONS.md`, history to `JOURNAL.md`.

Updated: 2026-12-24

## Dates

- **2026-12-19 and 20** — weekend: trial upload to Laravel Cloud.
- **2026-12-21** — last day to upload the demo to Laravel Cloud and check it.
- **2026-12-22** — freeze: no new features before the demo.
- **2026-12-23** — first demo, to a group of professionals: done, a complete success (user). New requirements came out of it for the second demo.
- **2026-12-24 to 29** — correct what the first group pointed out. Christmas is in between: choose few and clear changes.
- **2026-12-30** — second demo, to a different group, with those corrections: collect feedback again.
- **After the first or second demo, by 2027-01-10 at the latest** — define the final document storage: UUID links, one folder per company, files named by hash, encrypted (D-042 option C, D-046).

## Next work, in order of importance

User, 2026-12-23 (D-055). Goes before the rest of the development plan.

0. **Unify the views with shadcn** (D-056): done in general on 2026-12-24; small leftovers in `BACKLOG.md`. Next is the file system.
1. **File system** ("the heart of the system": evidence and reports need rigor and care): D-042 option C, D-046, D-047, by 2027-01-10. See "File system" in `BACKLOG.md`. **First step: settle with the user how to encrypt and who keeps the key.**
2. **Electronic signature**, as important as the first: the important documents signed electronically, with legal validity (certificate `.p12`, D-037). To define with the user: which documents, who signs, where the certificate is kept.
3. **Upload files directly to the employee's record** (less important).
4. **Logos of the companies on the generated documents.**

## Second demo (30 Dec)

1. **Dispensary module** (requested in the first demo): visits of hurt or ill employees, the storeroom medicines, and a morbidity dashboard that can be exported as a report. First version complete on 2026-12-23. See "Dispensary" in `BACKLOG.md`, D-049.
   - Waiting for the user: who takes over what the manager did and whether the manager sees health data (D-048); correcting a saved visit; who writes the migrations. For the professional: one storeroom or several, who runs it, controlled medicines, a photo of the current notebook.
   - Medicines: done 2026-12-23 (D-050). Visits: CRUD done the same day, with the medicines handed out (they leave the stock) and the instructions to the employee (D-052). A corrected or deleted visit gives the units back to the stock (confirmed). Dashboard by period done the same day. Its PDF too, only totals and without names (D-053). `DispensaryCareSeeder` fills them for the 30th: run it on the server after `migrate`, `RoleSeeder` and `MedicalKitSeeder`. Before the redeploy: back up, then `migrate` and `RoleSeeder` (new permissions). `migrate` also converts the stored timestamps to the time of Ecuador (D-057): deploy the code and migrate together.
2. Survey of the first demo (6 answers, see `JOURNAL.md` 2026-12-23): very good; what is left of what they asked is the repeated diagnosis alert and the electronic signature.

## Now (before 23 Dec)

- [x] **Full walkthrough in the browser** (`DEMO_SCENARIOS.md`), done with the user on 2026-12-18, scenario 2 again after the ICD-10 import (D-043).
- [x] **Demo on Laravel Cloud** (D-040): deployed by the user on 2026-12-18, users created, own domain (reported 2026-12-21). Not confirmed with the user:
  - [x] Files: confirmed by the user (2026-12-21): a redeploy wipes the `local` disk and the database keeps pointing to the lost files. No problem for the demo (do not redeploy between creating evidence and showing it); production needs our own separate bucket (D-047).
  - [x] ID cards: checked by the user on the live site (2026-12-21): an invalid ID card is rejected by the form; acceptable for the demo.
  - [x] `UsersSeeder` passwords: kept as they are for the demo (user, 2026-12-21: it is a trial, and real users will have other emails).
  - [x] `APP_DEBUG=false` on the live site: checked by the user (2026-12-23).
  - [x] Database backup: checked by the user (2026-12-23). It predates the five guests added that day: back up again after the new seed.
- [x] **Speech, user manual and satisfaction form**: prepared by the user (reported 2026-12-21). Claude drafts from 2026-12-18 as Claude Docs: manual https://claude.ai/artifact/5BaeyJLRwcE7wgRmLrJknQ, script https://claude.ai/artifact/QYyvrD2Ekb5HwSoj8SMKo8, survey https://claude.ai/artifact/EdRVaTpGXkL2Ms5xJhLFif.
- [x] **Satisfaction form in Google Forms**: built with `references/encuesta-google-forms.gs`; the user closed it on 2026-12-21. The same form for both groups so they can be compared.
- [ ] **After the feedback of the second demo: take the demo down** from Laravel Cloud, database and files included.
- [x] **Real companies** (2026-12-18): `CompanySeeder` now seeds the 13 client companies of `references/empresas_clientes.xlsx` (name, RUC, CIIU, address) with random staff (D-044). `UsersSeeder` adds the 3 real professionals (`@segsasas.test`) with the medical role in their companies and fixed random passwords written in the seeder. Local DB not reseeded yet (needs `migrate:fresh --seed`, ask first). `references/empresas_clientes.xlsx` holds ID cards and phones: do not commit it.

## Development plan after the demos

User, 2026-12-21: development goes on whatever the demos say. Order proposed by Claude the same day, approved by the user; demo corrections go first between 24 and 29 Dec. Details per item in `BACKLOG.md`.

1. **"Next work" above** (D-055): file system, electronic signature, uploads to the employee's record, logos.
2. **Small debt that FEMO needs**: diagnosis description taken from the catalog on the server; `FemoCatalog` and the blood type / laterality lists sent from the backend; errors next to each field.
3. **FEMO complete**: evaluation type (pre-employment, periodic, return, exit), states draft / signed / voided, physician signature (from "Next work") that makes it immutable, addendum instead of editing, numbered certificate, preload from the last evaluation. Then AUDIT and Fagerström screenings.
4. **Accidents and indicators**: full accident record (injuries, lost days), corrective actions with owner and deadline (5.a.3), optional due date on case boards (7.d.1, 9.h.1, 10.a.1), where hours worked are stored, IESS frequency and severity indexes with the formula shown.
5. **Company and professionals**: province and canton (confirmed by the boss), `professionals` + `company_professional`, choosing the signer of a document, worker record fields (shift, contract type), payroll import with `hired_at` and ID card check.
6. **Medical care**: dispensary (care, medicine kit with stock, sick leave becomes an absence), vulnerable group checkups and the disability quota, occupational disease deadlines with a working-day traffic light.
7. **Waiting on others, slot in when they answer**: PPE own table (user's migration), vaccination per vaccine (boss), IESS employer code (boss), Annual Plan (user's instructions).
8. **Hardening before production** (see "Required before production"): clinical data separation on the server, LOPDP read audit, confidentiality agreement and data authorization, client data export.

Also pending: deeper reviews of the risk matrix, the worker list and the real data in the FEMO form.

## Waiting for

**The boss**
- Vaccination: one record per worker, or per worker and vaccine. In the first survey, 4 of 6 professionals prefer one per worker.
- IESS employer code in the company record.

**The user**
- Test rule proposed on 2026-12-18: related tests while working, full suite before calling any code change done. No answer yet.
- Specific instructions for the Annual Occupational Health Plan (D-018).
- How to encrypt documents (D-046), left pending by the user on 2026-12-21: Claude recommends app encryption with its own key (`DOCUMENTS_KEY`, not `APP_KEY`), every document, key version per document, downloads only through the app; and who keeps the key backup (user or boss).
- PPE migration, which also settles PPE per type or per worker (D-025).
- Detailed instructions to hide the security activities from the physician.
- Who sees the risk matrices: today monitor all, manager read-only, physician nothing.
- Whether managers may see their company's audit log (D-036).
- Grants I added unasked: `read.sisat` and `read.documents` for the three roles, `read.vulnerability-groups` for the physician.
- Absences: calendar days, whole days only, end date required, optional certificate.
- FEMO file names: in English today, while the interface is in Spanish.

**A physician**
- Validation ranges of the vital signs.

## Required before production

- [ ] Clinical data separation enforced by the server (D-007).
- [ ] Remove the bypass of `EcuadorianIdCard` (at the official launch, D-041).
- [ ] Remove or skip `AuditLogSeeder`.
- [ ] **Document files in our own bucket**, apart from the app (D-047): the server disk is wiped on redeploy.
- [ ] **Move `fakerphp/faker` back to `require-dev`** (user, 2026-12-18, D-045): it was moved to `require` only so the demo seeders run on Laravel Cloud.
- [ ] Migrate documents with the old key `femo_document`.
- [ ] Medical and legal review.

## Estimate

Last revised 2026-12-16: 8–12 weeks for everything, 4–5 for a first production release. **Low confidence**: it extrapolates one very productive day and is not broken down by module. Redo it after the demos.
