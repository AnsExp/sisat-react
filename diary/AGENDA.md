# Agenda

What matters now. Read in full at the start of every session, so keep it short: details go to `BACKLOG.md`, reasons to `DECISIONS.md`, history to `JOURNAL.md`.

Updated: 2026-12-18

## Dates

- **2026-12-19 and 20** — weekend: trial upload to Laravel Cloud.
- **2026-12-21** — last day to upload the demo to Laravel Cloud and check it.
- **2026-12-22** — freeze: no new features before the demo.
- **2026-12-23** — first demo, to a group of professionals: collect feedback.
- **2026-12-24 to 29** — correct what the first group pointed out. Christmas is in between: choose few and clear changes.
- **2026-12-30** — second demo, to a different group, with those corrections: collect feedback again.
- **After New Year (from 2027-01-04)** — raise again with the user whether to change how documents are stored (D-042).

## Next session (planned 2026-12-18, late night)

The demo is for feedback, not a launch: what matters is that nobody gets stuck.

1. ~~Preparation: pending migrations.~~ Done by the user on 2026-12-18.
2. ~~Full walkthrough with the user.~~ Done 2026-12-18: nothing blocks. Scenario 6 skipped by the user; in 11 only screen sizes were checked. Findings in `DEMO_SCENARIOS.md`.
3. ~~Import all ICD-10 codes~~ Done 2026-12-18 (D-043), pushed in def651e. Scenario 2 and the absence form walked again by the user: pass.
4. Speech and feedback form (below). Survey, manual and script drafted; waiting for the user's review.
5. Cloud preparation (list below). 2026-12-18: the user declared the code ready for the first trial deploy on Laravel Cloud. The open items below are still unsolved in code: check them during the trial (files disk, ID card bypass on `APP_ENV=local`, Faker needs dev dependencies). Still due by 2026-12-21.

Not before the demo: new features, corrective actions, deeper reviews, full security.

## Now (before 23 Dec)

- [x] **Full walkthrough in the browser** (`DEMO_SCENARIOS.md`), done with the user on 2026-12-18, scenario 2 again after the ICD-10 import (D-043).
- [ ] **REMIND THE USER, by 2026-12-21 at the latest: upload the demo to Laravel Cloud and check that it works** (D-040). Mention it at the start of every session until it is done.
  - [ ] Files: everything is written to the `local` disk (`storage()` in `app/helpers.php`, `Board.php`). Confirm whether that disk survives a deploy or restart there; if not, use a bucket, or FEMO PDFs and evidence are lost.
  - [ ] ID cards: invalid ones stay accepted during the demo (D-041), but the bypass depends on `APP_ENV=local`, which must not be used on a public site. Move it to its own setting, off by default and on in the demo.
  - [x] Seeders use Faker, a dev dependency: `db:seed` failed on Laravel Cloud (`fake()` undefined). Faker moved to `require` (D-045).
  - [ ] Change the passwords of `UsersSeeder`: they are short and written in the repository, and the site will be public. `APP_DEBUG=false`.
  - [ ] Fictitious people only: security is still deferred (D-007).
  - [ ] Create one user per professional; run `RoleSeeder`.
  - [ ] Try the whole path there: login, FEMO with signature, download of both PDFs.
  - [ ] Back up the database so it can be restored before the 30 Dec demo.
- [ ] **User manual for the attendees**, drafted 2026-12-18 as a Claude Doc ("Manual de uso del sistema SISAT", https://claude.ai/artifact/5BaeyJLRwcE7wgRmLrJknQ): what the system does, profiles, modules, a guided FEMO test, short tests, demo limitations, glossary. Waiting for the user's review; the demo URL is a blank to fill once it is on Laravel Cloud.
- [ ] **Prepare the speech for the presentation.** No slides: the system itself is presented, with no managerial or administrative information. It can follow scenario 2 of `DEMO_SCENARIOS.md` (a whole FEMO) and end with the questions for the professionals. Script drafted 2026-12-18 as a Claude Doc ("Guion de la presentación del sistema SISAT", https://claude.ai/artifact/QYyvrD2Ekb5HwSoj8SMKo8): 45 min in 9 blocks, say/do lines, prepared answers, plan B. Waiting for the user's review.
- [ ] **Way to collect the feedback**, the same for both groups so it can be compared. Draft survey made 2026-12-18 as a Claude Doc ("Encuesta de satisfacción del sistema SISAT", https://claude.ai/artifact/EdRVaTpGXkL2Ms5xJhLFif): CSAT, NPS, SUS, per-module rating, discrepancies, the open questions (who imports employees, vulnerable without FEMO, mobile tables, vaccination, FEMO fields, vital sign ranges). Waiting for the user's review; remove the organizer section before handing it out.
- [ ] **After the feedback of the second demo: take the demo down** from Laravel Cloud, database and files included.
- [x] **Real companies** (2026-12-18): `CompanySeeder` now seeds the 13 client companies of `references/empresas_clientes.xlsx` (name, RUC, CIIU, address) with random staff (D-044). `UsersSeeder` adds the 3 real professionals (`@segsasas.test`) with the medical role in their companies and fixed random passwords written in the seeder. Local DB not reseeded yet (needs `migrate:fresh --seed`, ask first). `references/empresas_clientes.xlsx` holds ID cards and phones: do not commit it.

## Next

- [ ] Deeper reviews pending: risk matrix, worker list, real data in the FEMO form.
- [ ] Corrective actions with owner and deadline in accidents (indicator 5.a.3).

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
