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

1. Preparation: on 2026-12-18 this machine had three pending migrations (`trainings`, `doctors`, `audit_logs`). Ask the user whether to run `migrate:fresh --seed` (wipes the local database) or only what is missing.
2. Full walkthrough with the user, following `DEMO_SCENARIOS.md`, medical scenarios first. Fix what blocks, note the rest there.
3. If there is time, prepare the code for the cloud (list below).

Not before the demo: new features, corrective actions, ICD-10 search, deeper reviews, full security.

## Now (before 23 Dec)

- [ ] **Full walkthrough in the browser** (`DEMO_SCENARIOS.md`). On 2026-12-17 they were only checked over HTTP (they load without errors); the screens were not seen in a browser.
- [ ] **REMIND THE USER, by 2026-12-21 at the latest: upload the demo to Laravel Cloud and check that it works** (D-040). Mention it at the start of every session until it is done.
  - [ ] Files: everything is written to the `local` disk (`storage()` in `app/helpers.php`, `Board.php`). Confirm whether that disk survives a deploy or restart there; if not, use a bucket, or FEMO PDFs and evidence are lost.
  - [ ] ID cards: invalid ones stay accepted during the demo (D-041), but the bypass depends on `APP_ENV=local`, which must not be used on a public site. Move it to its own setting, off by default and on in the demo.
  - [ ] Seeders use Faker, a dev dependency: they fail if the server installs with `--no-dev`.
  - [ ] Change the passwords of `UsersSeeder`: they are short and written in the repository, and the site will be public. `APP_DEBUG=false`.
  - [ ] Fictitious people only: security is still deferred (D-007).
  - [ ] Create one user per professional; run `RoleSeeder`.
  - [ ] Try the whole path there: login, FEMO with signature, download of both PDFs.
  - [ ] Back up the database so it can be restored before the 30 Dec demo.
- [ ] **Prepare the speech for the presentation.** No slides: the system itself is presented, with no managerial or administrative information. It can follow scenario 2 of `DEMO_SCENARIOS.md` (a whole FEMO) and end with the questions for the professionals.
- [ ] **Way to collect the feedback**, the same for both groups so it can be compared.
- [ ] **After the feedback of the second demo: take the demo down** from Laravel Cloud, database and files included.
- [ ] **Real companies** loaded by the user, without staff or progress.

## Next

- [ ] Deeper reviews pending: risk matrix, worker list, real data in the FEMO form.
- [ ] Corrective actions with owner and deadline in accidents (indicator 5.a.3).
- [ ] ICD-10 search in the FEMO: `references/cie-10-clean.json` is ready, nothing uses it yet.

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
- [ ] Migrate documents with the old key `femo_document`.
- [ ] Medical and legal review.

## Estimate

Last revised 2026-12-16: 8–12 weeks for everything, 4–5 for a first production release. **Low confidence**: it extrapolates one very productive day and is not broken down by module. Redo it after the demos.
