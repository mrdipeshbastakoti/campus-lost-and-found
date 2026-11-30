# Maintenance and handoff

The current version is a local course project. A future team should first reproduce its existing behavior before adding features.

## Files and information to hand over

- The complete source and GitHub history, with a known working main revision.
- `README.md`, `docs/setup.md`, and the example configuration.
- `database/schema.sql` for a fresh installation. Existing databases need separate migration scripts when the schema changes.
- `docs/requirements.md`, `docs/design.md`, and the final report.
- The account, report, search, and claims guides.
- `docs/testing.md` and the three repeatable service-check scripts.
- `docs/reuse-and-licenses.md` and the official license references.
- A private record of deployment credentials and the configured photo-storage location, handed over separately from Git.
- A database backup and the matching `items` folder if existing data is being transferred.

Photo paths in the database refer to files under the configured storage root. Keeping only a database backup will lose the images. Keep both backups from the same point in time and protect them because the database contains private claims and account data.

## Restore and verify

1. Set up PHP, Apache, and MariaDB using the setup guide.
2. Restore the database backup into a separate database. Do not import the initial schema over existing tables.
3. Restore the matching photo folder outside `htdocs` and enter its location in the private configuration.
4. Run the CLI and browser setup checks.
5. Use a test account to confirm search, image display, private claims, decisions, and return status. Test a backup restore before replacing a working installation.

The initial schema is not a database upgrade tool. Later releases should keep numbered migration files, document their order, and test them against a copy of existing data.

## Three-year plan

| Period | Proposed maintenance work | How to check it |
|---|---|---|
| Year 1 | Fix reported defects, keep supported PHP/MariaDB versions, review access rules, and establish regular database/photo backups. Agree how long completed reports and claim evidence should be kept. | Run the script checks and full workflow after changes. Restore a backup in a separate environment. |
| Year 2 | Add pagination if searches become large. Add agreed features such as notifications only after defining privacy rules and updating requirements. | Test the new behavior, old report/claim workflows, and database migrations with realistic test data. |
| Year 3 | Review whether the same design still fits campus usage. Prepare a clean handoff, archive old releases, and plan any move to a hosted server. | A new maintainer follows the setup and restore guides without relying on the original team's PC. |

These are future plans. Automatic backups, notifications, a retention policy, and a hosted deployment are not implemented in this release.

## Refactoring completed during the final review

`search.php` previously had its own `searchEscape()` function with the same implementation as the shared `escape()` helper. The page now loads the shared bootstrap and uses `escape()`. Search input and results remain escaped, but the same HTML rule is maintained in one place.

`ClaimService::approve()` and `reject()` repeated the same finder, report-state, and pending-claim checks after locking their records. Those checks now run in their existing private `lockClaimContext()` helper. Lock order, exception behavior, and public methods remain the same. Permission and decision checks were rerun after the change.

Future refactoring should keep public behavior unchanged and be checked separately from new features. In particular, keep the report-first lock order when changing claim code.
