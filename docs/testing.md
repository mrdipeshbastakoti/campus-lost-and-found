# Testing and validation

Review date: 30 November 2026.

The final review used a separate Linux environment with PHP 8.4.27 and MariaDB 11.8.9. The schema was imported into a new test database, and photos were stored in a separate test folder. No teammate's local database or uploads were used.

## Results

| Check | Result | Scope |
|---|---|---|
| PHP syntax | 34 tracked PHP files passed | Pages, services, configuration example, helpers, and checking scripts |
| Search script | 21 checks passed | Names, filters, sorting, public fields, invalid input, and rollback |
| Report/search script | 29 checks passed | Posting, author-only lists, validation, lost-item recovery, and search integration |
| Claims script | 28 checks passed | Private lists, permissions, duplicate claims, rejection, approval, return, and cleanup |
| HTTP and competing-request checks | 112 checks passed | Accounts, sessions, forms, uploads, privacy, status changes, direct URLs, and competing claim requests |
| Mermaid diagrams | Six diagram blocks parsed successfully | Four design-guide diagrams and two report diagrams; this does not test application behavior |

The three committed service scripts account for 78 checks. The additional 112 assertions came from a separate review harness using real HTTP requests and independent PHP processes. That harness was used for this review and is not an application dependency. Its case results are saved in [verification-results.json](verification-results.json).

The review checked actual JPG and PNG uploads, rejected a renamed non-image and a file above 5 MB, and verified escaped public and private text. A deliberately failed report insert confirmed that its newly uploaded image was removed. CLI scripts returned 404 when requested through HTTP.

For competing requests, a separate database connection held the report lock while two workers attempted approval. Once released, one succeeded and the other was rejected; the database contained one approved claim, one closed claim, and a reserved report. A similar check allowed only one of two simultaneous duplicate submissions to create a claim.

## Team confirmation on Windows XAMPP

On 30 November 2026, Dipesh confirmed that all four members had completed the report, claim, approval, and return workflow on Windows XAMPP.

| Team member | Full workflow | Evidence recorded |
|---|---|---|
| Dipesh Bastakoti | Passed, reported by team leader | Confirmation in the project discussion |
| Sajan Dahal | Passed, reported by team leader | Confirmation in the project discussion |
| Surya KC | Passed, reported by team leader | Confirmation in the project discussion |
| Shiva Khadka | Passed, reported by team leader | Confirmation in the project discussion |

This confirmation does not supply a separate log, version list, screenshot set, or result for every negative test on every PC. The earlier setup output recorded MariaDB 10.4.32 on a Windows XAMPP machine. The fresh automated results above use the listed Linux versions.

## Repeat the script checks

Keep Apache/MySQL and the existing private configuration ready. From the project folder in a standard Windows XAMPP installation:

```bat
C:/xampp/php/php.exe scripts/check-setup.php
C:/xampp/php/php.exe scripts/check-search.php
C:/xampp/php/php.exe scripts/check-reports.php
C:/xampp/php/php.exe scripts/check-claims.php
```

Open `http://localhost/campus-lost-and-found/scripts/checklocal.php` to check the web server's PHP and storage access. Then repeat the module acceptance checklists for forms and browser behavior.

The search and report scripts create temporary rows inside a transaction and roll them back. The claims script creates its own temporary records, allows the service's transactions to finish, and explicitly deletes only those records in the final cleanup step. It uploads no images. If interrupted before cleanup, its temporary account emails begin with `ClaimCheck-` so those specific test records can be identified. Auto-increment counters can advance during checks.

## Development and review method

The project uses plain PHP assertions in CLI scripts and acceptance checklists. It does not use PHPUnit, Selenium, or a committed CI/CD workflow. The repository history does not demonstrate test-first development, so we do not describe the project as TDD.

The team used feature branches and pull requests, with Dipesh handling integration. This was practical review and checking rather than a formal inspection process. During the final review, source inspection covered database queries, server-side permissions, form tokens, output escaping, photo paths, and claim transaction ordering.

## Limits of the results

Passing these checks supports the tested cases; it does not prove every possible input or deployment is correct. The fresh HTTP checks used PHP's development server, not Windows Apache. Team confirmation covers the basic Windows workflow. Accessibility, sustained load, disaster recovery, and production hosting have not been formally tested.

For a presentation, use test accounts and dummy item details. Do not display real passwords, private claim evidence, or local database settings.
