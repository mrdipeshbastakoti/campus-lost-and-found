# Campus Lost-and-Found System

A Software Engineering course project for reporting lost and found belongings at Dong-Eui University.

## Features available on main

- Register, log in, and log out.
- Post lost or found reports with an optional JPG or PNG photo, up to 5 MB.
- Search by item name and filter by report type and status.
- Open public item details and view photos.
- View your own reports and mark an open lost report resolved after recovery.
- Submit private ownership claims for another student's open found report.
- Review claims on your own found reports and approve or reject them.
- Reserve an item after approval and record its return after handover.

Claim evidence is visible only to its claimant and the finder.

## Technologies

PHP 8 or later, HTML, CSS, JavaScript, and a MySQL-compatible database using InnoDB. The local development environment is XAMPP, which may provide MariaDB under the MySQL service name. PHP needs the `pdo_mysql` and `fileinfo` extensions.

## Run locally with Windows XAMPP

1. Clone or download the repository into `C:/xampp/htdocs/campus-lost-and-found`. The project files, including `index.php`, should be directly inside that folder.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Copy `config/config.example.php` to `config/config.php` and enter your local database settings.
4. For a new installation, open [phpMyAdmin](http://localhost/phpmyadmin/) and import [database/schema.sql](database/schema.sql). Import the initial schema once into a fresh installation; keep your existing database when updating the project.
5. Set `storage_path` to `C:/xampp/campus-lost-found-storage`. From a terminal in the project folder, run `C:/xampp/php/php.exe scripts/setup-storage.php` to create its `items` subfolder and check CLI write access. The storage folder is outside `htdocs`. Adjust the paths if XAMPP is installed elsewhere.
6. To support the full 5 MB photo allowance, check Apache's PHP settings through XAMPP Control Panel > Apache > Config > PHP (php.ini). Enable `file_uploads` and `fileinfo`, set `upload_max_filesize` to at least `5M` and `post_max_size` above that, such as `8M`, then restart Apache if you changed the settings.
7. Open the [browser setup check](http://localhost/campus-lost-and-found/scripts/checklocal.php). Confirm its Apache, database, and photo-storage checks pass.
8. Open [Campus Lost & Found](http://localhost/campus-lost-and-found/), register a test account, and try posting and searching for a report.

From a VS Code terminal opened in the project folder, you can also run the CLI setup check:

```bat
C:/xampp/php/php.exe scripts/check-setup.php
```

The browser check verifies Apache's access to the photo folder. CLI permissions can differ from Apache permissions.

Each teammate uses their own local database, configuration, and photos. Keep `config/config.php` and personal uploads out of Git.

## Incremental development

| Increment | Functionality | Status |
|---|---|---|
| 1 | Accounts: registration, login, logout | Merged into main |
| 2 | Reports, photos, search, details, and lost-item recovery | Merged into main |
| 3 | Private claims, approval/rejection, and confirmed returns | Merged into main |

Each increment adds working functionality and includes relevant review and testing before integration.

## Documentation

Start with [Understanding the project](docs/project-guide.md) for the workflow, member contributions and repository structure.

- [Local setup and troubleshooting](docs/setup.md)
- [Requirements and acceptance checks](docs/requirements.md)
- [Architecture and UML design](docs/design.md)
- [Accounts](docs/accounts.md)
- [Search and its verification command](docs/search.md)
- [Reports, photos, and local acceptance checks](docs/reports.md)
- [Claims, decisions, and returns](docs/claims.md)
- [Report and search integration checks](docs/report-search-checks.md)
- [Windows testing and result recording](docs/testing.md)
- [Reused software and licenses](docs/reuse-and-licenses.md)
- [Maintenance and three-year handoff plan](docs/maintenance.md)

## Course submission

The [final report](docs/final-report.md) follows the professor's eight required sections. Printable and editable copies are in [submission/](submission/). The [submission guide](docs/submission.md) explains the package contents and the remaining cover details to confirm.

The three increments are implemented. Dipesh confirmed that all four members completed the main workflow on Windows XAMPP. The testing guide explains how to repeat checks and record your own results.

## Team members

| Name | Student ID |
|---|---|
| Dipesh Bastakoti | 20244136 |
| Sajan Dahal | 20244210 |
| Shiva Khadka | 20244092 |
| Surya KC | 20244125 |
