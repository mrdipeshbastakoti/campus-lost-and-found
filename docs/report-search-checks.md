# Report and search integration checks

Run `scripts/check-reports.php` on the latest main branch. It checks that reports created and resolved through `ReportService` are returned correctly by `ReportSearch`.

## Run locally

Use the existing `config/config.php`, database, and external photo storage folder. The `users` and `item_reports` tables must use InnoDB. No schema import is needed.

From the project folder in XAMPP Shell:

```bash
php scripts/check-reports.php
```

From the VS Code terminal on a standard Windows XAMPP installation:

```bash
C:/xampp/php/php.exe scripts/check-reports.php
```

A successful run ends with:

```text
29 report and search integration checks passed.
```

A failure prints `FAIL:` and exits with status 1. If report-service files are missing, the script explains that the item-reports feature must be included first. Browser access returns an empty 404 and does not run the checks.

## Coverage

- Creating lost and found reports without photos and finding them by item name.
- Combining report-type and status filters.
- Returning only public fields from search.
- Showing only the author's reports in My Reports service results.
- Rejecting incomplete reports, impossible dates, and invalid types without adding searchable records.
- Rejecting another account's attempt to resolve a lost report.
- Keeping found reports open when the lost-report resolution action is attempted.
- Moving a recovered lost report from the open filter to the resolved filter.
- Keeping other reports unchanged and rejecting repeated recovery actions.
- Removing temporary reports and accounts afterward.

The script creates two temporary accounts and three reports in a database transaction. It rolls back on success or failure and checks that the temporary rows are gone. The report creation calls do not include uploads, so no photos are saved or deleted. MySQL may advance auto-increment counters even when records are rolled back.

## Record the run

Save the output from your own Windows XAMPP run, including the date and tester. The 29-check message above is the expected output when every assertion passes. It is not evidence of a new run on your PC.

This script checks service behavior without uploads. Also use the [report checklist](reports.md#local-acceptance-checks) for photos, forms and navigation. See [testing.md](testing.md) for the team's confirmed workflow and result format. Earlier assisted review results are preserved in [review-notes.md](review-notes.md).
