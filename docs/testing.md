# Testing on Windows XAMPP

Our team runs the website locally on Windows using XAMPP. This guide explains the main workflow, checks to repeat and how to record results. No additional operating system or testing framework is needed.

## What the team has confirmed

On 30 November 2026, Dipesh confirmed that all four members had completed the report, claim, approval and return workflow on Windows XAMPP. This is the team leader's confirmation; separate logs and exact software versions from every PC were not supplied. Earlier setup output showed MariaDB 10.4.32.

This confirms the main workflow. It does not mean every invalid input or permission check below was run by every member.

## Repeat the browser checks

Start Apache and MySQL in XAMPP. Use test accounts and dummy item details.

| Check | What should happen |
|---|---|
| Open the browser setup check | PHP, database and photo-storage checks pass |
| Register, log in and log out | A student can sign in; protected pages require login again after logout |
| Try a wrong password or duplicate registration | The request is rejected |
| Post a lost report without a photo | It appears in search and My Reports |
| Post a found report with a JPG or PNG | The thumbnail and detail image display correctly |
| Try a fake image or an image over 5 MB | It is rejected without creating a report |
| Search by name, type and status | Results match the selected options; no matches show an empty-results message |
| Submit a claim from another account | The claim starts pending; its evidence stays private |
| Try the review page as an unrelated student | Access is denied |
| Approve a claim as the finder | The item becomes reserved, not returned; other pending claims close |
| Confirm handover as the finder | The item becomes returned and rejects new claims |
| Recover a lost item as its author | Its report becomes resolved |

Use a separate browser profile or sign out between accounts. For detailed cases, see [accounts](accounts.md), [reports](reports.md) and [claims](claims.md).

## Optional script checks

The project includes plain PHP checking scripts. With MySQL running and the local configuration ready, run these from the project folder in the VS Code terminal:

```bat
C:/xampp/php/php.exe scripts/check-setup.php
C:/xampp/php/php.exe scripts/check-search.php
C:/xampp/php/php.exe scripts/check-reports.php
C:/xampp/php/php.exe scripts/check-claims.php
```

Adjust the PHP path if XAMPP is installed elsewhere. Search should finish with 21 checks passed, reports with 29, and claims with 28. These are expected successful outputs, not new Windows results recorded by this guide. Save the output from your own run.

The search and report scripts create temporary records and roll them back. The claims script removes only its own temporary records after its checks. If interrupted, it may leave records with account emails beginning `ClaimCheck-`. The scripts upload no photos and can advance database ID counters. Use a local development database.

Open http://localhost/campus-lost-and-found/scripts/checklocal.php for the browser setup check. The service scripts run in the terminal and do not replace browser testing of forms, navigation and actual uploads.

## Record results

For each new test run, record the date, tester, environment, action, expected result and actual result. A short record can use this format:

| Date and tester | Test | Expected result | Actual result and evidence |
|---|---|---|---|
| Fill after running | Wrong password | Login rejected | Record what happened and the screenshot or output location |

Do not mark a check passed before running it. Keep screenshots free of real passwords, private claim details and local credentials.

## Review and limits

The team used feature branches, pull requests and relevant local checks when combining features. We used plain PHP scripts rather than PHPUnit or Selenium, and did not follow test-first development or set up an automatic CI/CD pipeline.

Additional automated results from the separate assisted review are preserved in [review-notes.md](review-notes.md). They are not the team's Windows test record. The application has not had formal production load, accessibility or disaster-recovery testing.
