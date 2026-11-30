# Campus Lost and Found System

Software Engineering Term Project Report

Course: Software Engineering 502098-003  
Department: Intelligence Computing  
University: Dong-Eui University  
Submitted to: Software Engineering Instructor  
Submission period: December 2026

| Team member | Student ID | Main responsibility |
|---|---|---|
| Dipesh Bastakoti | 20244136 | Team lead, requirements, foundation, shared layout, search, and integration |
| Sajan Dahal | 20244210 | Accounts, sessions, and setup diagnostics |
| Surya KC | 20244125 | Lost/found reports, photos, and report details |
| Shiva Khadka | 20244092 | Private claims, decisions, and return confirmation |

Repository: https://github.com/mrdipeshbastakoti/campus-lost-and-found

## Contents

1. Executive Summary and Business Vision
2. Software Process and Agile Methodology
3. Requirements Engineering
4. System Modeling
5. Architectural Design
6. Design Implementation and Reuse
7. Software Testing and Validation
8. Software Evolution and Maintenance

## 1 Executive Summary and Business Vision

Students can lose belongings in classrooms, the library, and other campus areas. Our project provides one place to report these items and search for matching reports. A student who recognises a found item can send private identifying details. The finder reviews those details and records the decision and eventual return.

The first version includes accounts, lost/found reports, optional photos, search filters, private claims, and recovery or return status. Students arrange the physical handover outside the website. Keeping identifying details private helps the finder assess a claim without publishing the owner's evidence.

We classify the system as a generic campus lost-and-found product prototype. Its first interface uses Dong-Eui University branding, but the same workflow could serve another campus after configuration and interface changes. It is a student project; it has not been commissioned or deployed as an official university service.

The working version runs locally with PHP and a MySQL-compatible database through XAMPP. The project demonstrates a complete small workflow and a shared development process. Production hosting and automated ownership verification are outside this release.

## 2 Software Process and Agile Methodology

### Incremental development

We used incremental development because accounts, reporting, and ownership decisions have different responsibilities and dependencies. We integrated a working part before moving to the next dependent part.

| Increment | Added behavior | Repository evidence |
|---|---|---|
| 1 Accounts | Registration, login, logout, sessions, and account navigation | PR 3 |
| 2 Reports and search | Lost/found reports, photos, item details, search filters, and lost-item recovery | PRs 4 and 7 |
| 3 Claims and returns | Private evidence, finder decisions, reservation, and confirmed return | PR 8 |

The foundation and shared layout were added in PRs 1 and 2. Storage setup, clearer diagnostics, integration checks, and setup documentation were added in PRs 9-11. The final review updates the design and report, adds repeatable claim checks, and removes outdated instructions.

This approach let us check the account feature before reports relied on it. Claims were then connected to existing users and reports. Earlier features stayed available as later increments were added.

### Team coordination and agile practices

The team divided work by feature. Sajan's account work supported Surya's reporting pages and Shiva's claims pages. Dipesh managed the shared requirements, search, branch integration, and pull-request merges. The main responsibilities are listed on the cover.

Coordination focused on feature dependencies and what was ready to merge. Requirements were first recorded as functional and non-functional requirements. This report also presents them as user stories so the connection to student needs is clear.

We used small changes, feature branches, pull requests, and repeated checks. We did not maintain formal Scrum ceremonies, a recorded daily stand-up log, or a test-first development process. The process is best described as incremental development with practical team review.

## 3 Requirements Engineering

### User requirements

The requirements were discussed within the team and recorded in `docs/requirements.md`. Formal classmate interview notes were not collected. The following stories describe the intended student experience.

| Story | Student need | Requirement |
|---|---|---|
| US-01 | Register and sign in to manage reports and claims | FR-01 |
| US-02 | Report a lost or found item with its place and date | FR-02 |
| US-03 | Search item names and open matching details | FR-03, FR-04 |
| US-04 | Send ownership evidence privately | FR-05, FR-06 |
| US-05 | Review claims on my own found reports | FR-07 |
| US-06 | Confirm a completed handover | FR-08 |
| US-07 | Mark my lost belonging recovered | FR-09 |
| US-08 | Attach and view an item photo | FR-10, FR-11 |

### Functional requirements

| ID | Required behavior |
|---|---|
| FR-01 | Register, sign in, and sign out |
| FR-02 | A signed-in student posts a lost or found report with name, description, location, and date |
| FR-03 | Visitors browse reports and open details |
| FR-04 | Visitors search by item name; the implementation also provides type and status filters |
| FR-05 | A student submits private evidence for another student's open found report |
| FR-06 | The claimant and finder can view their shared evidence; another account cannot |
| FR-07 | Only the finder approves or rejects pending claims; approval reserves the report and closes competing pending claims |
| FR-08 | Only the finder records return after handover |
| FR-09 | The author marks an open lost report resolved after recovery |
| FR-10 | A report accepts one optional JPG or PNG up to 5 MB |
| FR-11 | Lists show a thumbnail and details show a larger image, with a placeholder when no photo exists |

### Non-functional requirements

| ID | Constraint and how it is checked |
|---|---|
| NFR-01 | Public pages exclude claim evidence and account email addresses; inspect signed-out and unrelated-account responses |
| NFR-02 | Store password hashes using PHP password functions; check registration, login, and stored values |
| NFR-03 | Use prepared SQL statements and escape displayed user text; test SQL-like and HTML-like input |
| NFR-04 | Check login, ownership, and form tokens on the server; unauthorized changes must leave data unchanged |
| NFR-05 | Allow at most one approved claim per found report; test competing requests |
| NFR-06 | All four members can run the project using the setup instructions |
| NFR-07 | Check actual image type/size and generate unique filenames; reject invalid uploads |
| NFR-08 | Failed submissions leave no incomplete report or newly uploaded image under normal writable-storage conditions |

If the filesystem prevents photo cleanup, the service logs the failure for maintenance. This is a remaining operational limit rather than a guarantee that deletion can succeed under every storage failure.

## 4 System Modeling

### System boundary and roles

The application includes the PHP pages, service classes, session checks, database, and photo storage. Students interact through a browser. Physical handover and communication between students happen outside this version of the software.

A visitor can browse and search. A signed-in student can post reports. A claimant submits evidence for a found item, while a finder owns the found report and decides its claims. Finder and claimant are roles of the same student account type.

### UML class diagram

The following conceptual classes describe the records stored in the three tables. Each report has one author. Each claim refers to one report and one claimant. A user can have zero or many reports and claims. The PHP implementation handles these records as arrays and IDs through service classes.

```mermaid
classDiagram
    direction TB
    class User {
        user_id : int
        name : string
        email : string
    }
    class ItemReport {
        report_id : int
        item_name : string
        report_type : string
        status : string
    }
    class Claim {
        claim_id : int
        identifying_detail : string
        status : string
    }
    User "1" -- "0..*" ItemReport : posts
    User "1" -- "0..*" Claim : submits
    ItemReport "1" -- "0..*" Claim : receives
```

The stored links use `item_reports.user_id`, `claims.claimant_id`, and `claims.report_id`. The full schema includes descriptions, dates, password hashes, and optional photo paths. `docs/design.md` also contains a diagram of the actual PHP service classes.

### UML sequence diagram

For the main claim use case, a student recognises a found wallet and submits a detail that was not made public. This diagram shows a successful submission; failed validation is explained after it.

```mermaid
sequenceDiagram
    actor Student
    participant Page as claim.php
    participant Service as ClaimService
    participant DB as Database
    Student->>Page: Submit private identifying details
    Page->>Page: Check login and form security token
    Page->>Service: Call submit() with the signed-in user ID
    Service->>Service: Check the identifying details
    Service->>DB: Start transaction and lock the report
    DB-->>Service: Current report details
    Service->>Service: Check open found report and different author
    Service->>DB: Check for a pending duplicate and save the new claim
    DB-->>Service: Claim saved after commit
    Service-->>Page: New claim ID
    Page-->>Student: Redirect to My claims
```

The service rejects a claim on the student's own report, a report that is no longer open, a pending duplicate, or evidence outside the allowed length. Failed database operations roll back the claim transaction.

The finder later reviews the private evidence and confirms approval. The chosen claim becomes approved, competing pending claims close, and the item becomes reserved. A separate confirmation after physical handover marks the report returned. Approval alone does not record a handover.

## 5 Architectural Design

### Logical view

Accounts identify students. Reports describe belongings. Search exposes public report fields. Claims hold private evidence and decisions. Photo storage checks and serves images. The service classes separate these responsibilities so changes can be located without editing every page.

### Process view

The browser sends a request to Apache/PHP. A page checks input and permission, calls a service, and returns HTML or a redirect. PHP sessions keep the user signed in. Services access MySQL/MariaDB through PDO.

Claim changes use database transactions. Each mutation locks the report before changing claim data, and conflicting requests check the latest state after waiting for that lock. Related approval changes are saved together. A failed report insert triggers an attempt to remove its newly uploaded photo.

### Development view

| Location | Responsibility |
|---|---|
| Root PHP pages | Forms, results, and request handling |
| `src/` | Account, report, search, claim, session, database, and photo classes |
| `includes/` | Shared setup, validation helpers, layout, and navigation |
| `assets/` | CSS and the optional browser photo preview |
| `config/` and `database/` | Example configuration and initial schema |
| `scripts/` and `docs/` | Setup/checking commands and project documentation |

### Physical view

The local XAMPP installation runs Apache/PHP and MySQL/MariaDB on a development PC. The browser can run on the same PC. The website is under `C:/xampp/htdocs/campus-lost-and-found`. Photos are stored outside `htdocs`, for example under `C:/xampp/campus-lost-found-storage/items`.

Each teammate keeps a private configuration, local database, and photo folder. GitHub stores the source and history; it does not execute the PHP application.

### Patterns and quality needs

The system uses a client-server structure with separated page, service, and storage responsibilities. Pages combine presentation and request handling. Services contain application rules, and Database and PhotoStorage provide access to stored resources.

Shared layout and helpers reduce repeated code. Server-side ownership checks protect private claims. Prepared statements, foreign keys, and transactional decisions support consistent records. External photo storage and generated filenames reduce upload risks. These decisions address the maintainability, privacy, and consistency requirements without introducing a large framework.

## 6 Design Implementation and Reuse

### Mapping the models to code

The conceptual records are stored in `users`, `item_reports`, and `claims`. The application does not create separate User or ItemReport objects. Its service classes return arrays for records and integer IDs for newly created records.

| PHP class | Main role and example methods |
|---|---|
| AuthService | Account rules through `register()`, `login()`, and `logout()` |
| Session | Session startup and form-token generation/validation |
| ReportService | `create()`, `findById()`, `listByUser()`, and `markResolved()` |
| ReportSearch | Public queries through `search()` |
| ClaimService | Claim submission, private lists, approval/rejection, and `markReturned()` |
| PhotoStorage | Validates and stores images through `save()`, `path()`, and `delete()` |
| Database | Supplies the PDO connection through `connect()` |

Private service helpers keep validation and locking details inside their classes. For example, the claim service checks the finder and claim state after locking the records. The pages receive a result or a handled error rather than performing those decisions directly.

### Reused software and licenses

We reused PHP sessions, PDO, password hashing, file inspection, and random filename generation. We used Apache and MariaDB through XAMPP instead of building server or database software. No third-party application framework, external API, downloaded font, or Composer package is bundled.

| Software | License or terms used in the audit |
|---|---|
| PHP 8.4.27 | PHP License 3.01 notices, with separate Zend Engine and bundled-component notices; current PHP licensing also documents the BSD-3-Clause upgrade option |
| MariaDB Server | GPL version 2 |
| Apache HTTP Server | Apache License 2.0 |
| XAMPP and phpMyAdmin | XAMPP compilation under GPL with separate component licenses; phpMyAdmin under GPL version 2 |
| Git and Mermaid | Git under GPL version 2; Mermaid under MIT |
| VS Code and GitHub | VS Code distribution under Microsoft terms; GitHub under its service terms |

The submission contains our application source and report, not the tools or their installers. We keep official license references in `docs/reuse-and-licenses.md`. If a future team redistributes a tool or copies a library into the application, it must preserve the notices and meet that version's license conditions. We have not assigned a new open-source license to the team's application code.

### Configuration management

Team members committed feature work on named branches, such as `feature/accounts`, `feature/search-and-filters`, `feature/item-reports`, and `feature/claims-and-returns`. Dipesh reviewed and integrated the work through pull requests. Merge commits retain the feature history.

The GitHub history records a branch-placement mistake during report development. Two report files reached main before the feature was ready. PRs 5 and 6 preserved the work on the feature branch and coordinated the cleanup before the completed report feature was merged in PR 7. The original commits were retained.

For overlapping edits, the team compares the intended behavior, keeps the required changes, and reruns the relevant checks before merging. The recorded branch-placement correction provides a concrete integration example; a separate formal conflict-resolution log was not kept.

The repository tracks the configuration example and schema. Local `config.php`, real uploads, and private settings are ignored. Existing databases are kept when pulling updates; the initial schema is only for a fresh installation.

## 7 Software Testing and Validation

### Development testing

The project uses plain PHP checking scripts and module acceptance checklists. The final review ran the following checks with PHP 8.4.27 and MariaDB 11.8.9 in a separate Linux environment.

| Check | Recorded result |
|---|---|
| PHP syntax | 34 tracked PHP files passed |
| Search service | 21 checks passed |
| Report and search integration | 29 checks passed |
| Claims and returns | 28 checks passed |
| HTTP requests and competing claim requests | 112 checks passed |
| UML source | Mermaid diagram blocks parsed successfully |

The checks cover successful operations, invalid inputs, authorization, form tokens, escaped text, image uploads, private evidence, and allowed status changes. A failed database insert left no newly uploaded image. Competing approval requests produced one approved claim, one closed claim, and a reserved report. Competing duplicate submissions created only one claim.

The committed search and report scripts roll back their temporary rows. The claims script needs its service transactions to finish, so it explicitly removes only its own temporary records afterward. All three are CLI-only. The additional HTTP/concurrency harness used real requests and separate PHP processes during review; it is not required to run the application.

On 30 November 2026, Dipesh confirmed that all four team members completed the full report, claim, approval, and return workflow on Windows XAMPP. This is team-reported validation. Individual logs and exact versions from all four PCs were not supplied. The earlier Windows setup output recorded MariaDB 10.4.32.

### Quality management

We used feature branches, pull requests, code review, and repeatable checks. We did not use PHPUnit, Selenium, a committed CI/CD pipeline, or a recorded test-first process. The project is therefore not presented as TDD or formal continuous integration.

Source review checked prepared queries, output escaping, form-token checks, ownership checks, photo paths, and claim lock order. `docs/testing.md` explains how to repeat the committed checks, while `docs/verification-results.json` records the final review results and tested PHP file hashes.

The results cover the tested cases. The fresh web checks used PHP's development server rather than Windows Apache. Sustained load, a formal accessibility audit, production hosting, and disaster recovery have not been tested. A wider release would need those checks.

## 8 Software Evolution and Maintenance

### Refactoring completed

The search page repeated the shared HTML-escaping function under the name `searchEscape()`. We changed it to load the shared bootstrap and call `escape()`. The HTML behavior stays the same, while future escaping changes have one place to maintain.

The approve and reject methods repeated the same finder, report-state, and pending-claim checks. We moved those checks into the existing private locked-claim helper. Public methods and report-first locking stay unchanged. Permission, status, and competing-request checks passed after the refactoring.

### Future handoff and three-year plan

| Period | Planned work |
|---|---|
| Year 1 | Fix reported defects, use supported runtime versions, review permissions, agree data-retention rules, and establish matching database/photo backups |
| Year 2 | Add pagination as records grow; consider agreed features such as notifications after updating requirements, privacy rules, and tests |
| Year 3 | Review campus usage, validate any hosted deployment, update the documentation, and transfer the project to a new maintainer |

These are proposed maintenance activities. Automatic backups, notifications, and retention rules are not implemented in the current version.

A new team needs the source and Git history, setup guide, example configuration, schema and future migrations, requirements, design, module guides, test results, and license references. Existing data also needs a database backup and the matching photo folder. Credentials must be transferred privately.

To restore an installation, restore the database into a separate environment, copy the matching image folder, update the private configuration, and run setup and workflow checks. The initial schema must not be imported over existing tables. Future schema changes should use documented migration scripts. `docs/maintenance.md` gives the handoff and restore steps.

## References and development support

The report follows the supplied *Software Engineering Project Documentation* template for Chapters 1-9. The repository's requirements, source, commit history, and pull requests provide the project evidence.

Official license references include PHP licensing at https://www.php.net/license/, MariaDB Server at https://github.com/MariaDB/server, Apache licensing at https://httpd.apache.org/docs/2.4/license.html, and XAMPP licensing at https://www.apachefriends.org/about.html. The complete list is in `docs/reuse-and-licenses.md`.

ChatGPT assisted with preparing and reviewing parts of the code, checking scripts, diagrams, and documentation. Team members committed their assigned feature work, and Dipesh managed integration. The team remains responsible for understanding and demonstrating the submitted system.
