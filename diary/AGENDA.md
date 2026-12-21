# Agenda

What matters now. Read in full at the start of every session, so keep it short: details go to `BACKLOG.md`, reasons to `DECISIONS.md`, history to `JOURNAL.md`.

Updated: 2026-12-21

## Dates

- **2026-12-19 and 20** — weekend: trial upload to Laravel Cloud.
- **2026-12-21** — last day to upload the demo to Laravel Cloud and check it.
- **2026-12-22** — freeze: no new features before the demo.
- **2026-12-23** — first demo, to a group of professionals: collect feedback.
- **2026-12-24 to 29** — correct what the first group pointed out. Christmas is in between: choose few and clear changes.
- **2026-12-30** — second demo, to a different group, with those corrections: collect feedback again.
- **After the first or second demo, by 2027-01-10 at the latest** — define the final document storage: UUID links, one folder per company, files named by hash, encrypted (D-042 option C, D-046).

## Next session (2026-12-22, freeze day)

1. **Make the satisfaction form in Google Forms with the user** (user's request, 2026-12-21), from the survey the user prepared. Same form for both groups; a link or QR to show at the end of the presentation.
2. If there is time, pick the first block of the development plan below.

The user walked the live site again on 2026-12-21: no problems. Not before the demo: new features.

## Now (before 23 Dec)

- [x] **Full walkthrough in the browser** (`DEMO_SCENARIOS.md`), done with the user on 2026-12-18, scenario 2 again after the ICD-10 import (D-043).
- [x] **Demo on Laravel Cloud** (D-040): deployed by the user on 2026-12-18, users created, own domain (reported 2026-12-21). Not confirmed with the user:
  - [ ] Files: everything is written to the `local` disk. Does it survive a redeploy or restart there? If not, FEMO PDFs and evidence made during the demo are lost.
  - [ ] ID cards: the bypass depends on `APP_ENV=local` (D-041). How was it handled on the public site?
  - [ ] `UsersSeeder` passwords changed and `APP_DEBUG=false`.
  - [ ] Back up the database so it can be restored before the 30 Dec demo.
- [x] **Speech, user manual and satisfaction form**: prepared by the user (reported 2026-12-21). Claude drafts from 2026-12-18 as Claude Docs: manual https://claude.ai/artifact/5BaeyJLRwcE7wgRmLrJknQ, script https://claude.ai/artifact/QYyvrD2Ekb5HwSoj8SMKo8, survey https://claude.ai/artifact/EdRVaTpGXkL2Ms5xJhLFif.
- [ ] **2026-12-22: upload the satisfaction form to Google Forms** (user). The same form for both groups so they can be compared.
- [ ] **After the feedback of the second demo: take the demo down** from Laravel Cloud, database and files included.
- [x] **Real companies** (2026-12-18): `CompanySeeder` now seeds the 13 client companies of `references/empresas_clientes.xlsx` (name, RUC, CIIU, address) with random staff (D-044). `UsersSeeder` adds the 3 real professionals (`@segsasas.test`) with the medical role in their companies and fixed random passwords written in the seeder. Local DB not reseeded yet (needs `migrate:fresh --seed`, ask first). `references/empresas_clientes.xlsx` holds ID cards and phones: do not commit it.

## Development plan after the demos

User, 2026-12-21: development goes on whatever the demos say. Order proposed by Claude the same day, approved by the user; demo corrections go first between 24 and 29 Dec. Details per item in `BACKLOG.md`.

1. **Documents, by 2027-01-10** (D-042 option C, D-046): `company_id` and UUID on `documents`, one folder per company, files named by hash, encrypted; move the existing files; drop `visibleIn`. Clears the `sha256` leftovers in the debt list.
2. **Small debt that FEMO needs**: diagnosis description taken from the catalog on the server; `FemoCatalog` and the blood type / laterality lists sent from the backend; errors next to each field.
3. **FEMO complete**: evaluation type (pre-employment, periodic, return, exit), states draft / signed / voided, physician signature that makes it immutable, addendum instead of editing, numbered certificate, preload from the last evaluation. Then AUDIT and Fagerström screenings.
4. **Accidents and indicators**: full accident record (injuries, lost days), corrective actions with owner and deadline (5.a.3), optional due date on case boards (7.d.1, 9.h.1, 10.a.1), where hours worked are stored, IESS frequency and severity indexes with the formula shown.
5. **Company and professionals**: province and canton (confirmed by the boss), `professionals` + `company_professional`, choosing the signer of a document, worker record fields (shift, contract type), payroll import with `hired_at` and ID card check.
6. **Medical care**: dispensary (care, medicine kit with stock and expiry, sick leave becomes an absence), vulnerable group checkups and the disability quota, occupational disease deadlines with a working-day traffic light.
7. **Waiting on others, slot in when they answer**: PPE own table (user's migration), vaccination per vaccine (boss), IESS employer code (boss), Annual Plan (user's instructions).
8. **Hardening before production** (see "Required before production"): clinical data separation on the server, LOPDP read audit, confidentiality agreement and data authorization, client data export.

Also pending: deeper reviews of the risk matrix, the worker list and the real data in the FEMO form.

## Waiting for

**The boss**
- Vaccination: one record per worker, or per worker and vaccine.
- IESS employer code in the company record.

**The user**
- Test rule proposed on 2026-12-18: related tests while working, full suite before calling any code change done. No answer yet.
- Specific instructions for the Annual Occupational Health Plan (D-018).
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
- [ ] **Move `fakerphp/faker` back to `require-dev`** (user, 2026-12-18, D-045): it was moved to `require` only so the demo seeders run on Laravel Cloud.
- [ ] Migrate documents with the old key `femo_document`.
- [ ] Medical and legal review.

## Estimate

Last revised 2026-12-16: 8–12 weeks for everything, 4–5 for a first production release. **Low confidence**: it extrapolates one very productive day and is not broken down by module. Redo it after the demos.
