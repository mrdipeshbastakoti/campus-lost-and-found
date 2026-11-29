# System design - Campus Lost-and-Found System

Status: Implementation-aligned design, reviewed on 29 November 2026 against main commit `dadce1516d9f7366011472740302c9339f737944`. Accounts, reports/search, and claims/returns are merged. Local acceptance results should be recorded separately from this design review.

## 1. System scope and boundaries

The system helps students report lost and found belongings, search public reports, submit private ownership evidence, and record recovery or return. A finder is the author of a found report; a claimant is another student claiming that item. Both use the same kind of registered account.

| User role | Interaction with the system |
|---|---|
| Visitor | Browse and search public reports, view details and photos, register or log in |
| Registered student | Post reports, view own reports, resolve own open lost reports |
| Claimant | Submit evidence for another student's open found report and view own claims |
| Finder | Review claims on own found reports, approve/reject pending claims, and confirm return |

The application boundary includes the PHP pages, service classes, session checks, database access, and photo storage/serving. Users interact through a browser. The physical handover happens outside the software; the finder confirms it afterward. Ownership evidence is reviewed by the finder. The initial scope includes manual decisions and final approval. Chat, notifications, automated ownership matching, dispute handling, and reservation reopening remain future options.

## 2. Structural models

### 2.1 Conceptual domain class diagram

These conceptual classes correspond to the three database tables. Their fields describe stored records. The current PHP services return associative arrays or integer IDs for these records.

```mermaid
classDiagram
    direction TB
    class User {
        -user_id : int
        -name : string
        -email : string
        -password_hash : string
        -created_at : datetime
    }
    class ItemReport {
        -report_id : int
        -user_id : int
        -item_name : string
        -description : string
        -location : string
        -event_date : date
        -report_type : lost_or_found
        -status : report_status
        -photo_path : optional_string
        -created_at : datetime
    }
    class Claim {
        -claim_id : int
        -report_id : int
        -claimant_id : int
        -identifying_detail : string
        -status : claim_status
        -created_at : datetime
    }
    User "1" -- "0..*" ItemReport : posts
    User "1" -- "0..*" Claim : submits
    ItemReport "1" -- "0..*" Claim : receives
```

Each report has one author. Each claim has one claimant and one report. The `claimant_id` field references `users.user_id`. Claim submission rules restrict claims to open found reports owned by another user. The relationship multiplicities describe the stored relationships; authorization and status rules are enforced by the services.

### 2.2 Implemented PHP class diagram

This diagram shows the actual application classes, their main attributes, and public operations. Constructors and private helper methods are omitted for readability. `+` means public, `-` means private, `$` marks a static member, and `?` means nullable.

```mermaid
classDiagram
    direction TB
    class AuthService {
        +register(name, email, password) int$
        +login(email, password) bool$
        +currentUserId() ?int$
        +requireLogin() int$
        +logout() void$
    }
    class Session {
        +start() void$
        +csrfToken() string$
        +validCsrf(token) bool$
    }
    class ReportService {
        -database : PDO
        -photos : ?PhotoStorage
        +create(userId, data, photo) int
        +findById(reportId) array
        +listByUser(userId) array
        +markResolved(reportId, actorId) void
    }
    class ReportSearch {
        +search(keyword, type, status) array$
    }
    class ClaimService {
        -pdo : PDO
        +findFoundReport(reportId) array
        +finderReport(reportId, actorId) array
        +submit(reportId, claimantId, evidence) int
        +listByClaimant(actorId) array
        +listForReport(reportId, actorId) array
        +listOwnFoundReports(actorId) array
        +approve(claimId, actorId) void
        +reject(claimId, actorId) void
        +markReturned(reportId, actorId) void
    }
    class PhotoStorage {
        -directory : string
        +save(upload) ?string
        +path(relative) string
        +delete(relative) void
    }
    class Database {
        -connection : ?PDO$
        +connect() PDO$
    }
    AuthService ..> Database : obtains connection
    ReportService ..> Database : obtains connection
    ReportSearch ..> Database : obtains connection
    ClaimService ..> Database : obtains connection
    ReportService --> PhotoStorage : manages photos
```

`Session` is used by the shared bootstrap and page handlers. Those procedural files are shown in the development view below. `AuthService` reads and updates the active PHP session. `Database::connect()` supplies a shared PDO connection within a request. `ReportService` and `ClaimService` also accept an injected PDO connection through their constructors.

| Class | Source file | Responsibility |
|---|---|---|
| AuthService | [src/AuthService.php](../src/AuthService.php) | Registration, password verification, authenticated user ID, and logout |
| Session | [src/Session.php](../src/Session.php) | Session initialization and CSRF token generation/verification |
| ReportService | [src/ReportService.php](../src/ReportService.php) | Report creation, detail/author queries, and lost-report recovery |
| ReportSearch | [src/ReportSearch.php](../src/ReportSearch.php) | Public item-name search and type/status filters |
| ClaimService | [src/ClaimService.php](../src/ClaimService.php) | Private claim queries, submission, decisions, and returns |
| PhotoStorage | [src/PhotoStorage.php](../src/PhotoStorage.php) | Upload validation, unique filenames, safe paths, and cleanup |
| Database | [src/Database.php](../src/Database.php) | Configuration-based PDO connection |

`register()`, report `create()`, and claim `submit()` return integer IDs. Detail/list methods return arrays. `currentUserId()` returns null when signed out. Missing report lookups raise an explicit exception. Photo `save()` returns null when no photo was supplied. These return types connect the conceptual records to the current PHP implementation.

## 3. Interaction models

The Database lifeline represents the MySQL/MariaDB server accessed through PDO. The PHP `Database` class supplies the connection used by the services.

### 3.1 Submit a private ownership claim

Precondition: the claimant is signed in and has opened a found report. The page obtains the acting user ID from the session. Shared bootstrap/authentication and the page's initial report lookup are condensed into the page-validation step.

```mermaid
sequenceDiagram
    actor Student as Claimant
    participant Page as claim.php
    participant Service as ClaimService
    participant DB as Database
    Student->>Page: POST report ID, evidence, CSRF token
    Page->>Page: Require login, look up report, check CSRF
    Page->>Service: submit(reportId, sessionUserId, evidence)
    Service->>Service: Validate actor and evidence length
    Service->>DB: BEGIN and lock report FOR UPDATE
    DB-->>Service: Current report and author
    Service->>Service: Check open found report and different author
    alt Report is eligible
        Service->>DB: Check pending duplicate FOR UPDATE
        DB-->>Service: Existing pending claim, if any
        alt No pending duplicate
            Service->>DB: INSERT claim with pending status
            Service->>DB: COMMIT
            Service-->>Page: New claim ID
            Page-->>Student: 303 redirect to my-claims.php
        else A pending claim already exists
            Service->>DB: ROLLBACK
            Service-->>Page: DomainException with 409
            Page-->>Student: Display duplicate-claim error
        end
    else Ownership or state check fails
        Service->>DB: ROLLBACK
        Service-->>Page: DomainException with 403 or 409
        Page-->>Student: Display error without saving a claim
    end
```

Evidence is trimmed and must contain 10-2,000 Unicode characters. Missing/invalid login or CSRF is handled before mutation. A missing report produces 404; validation errors produce 422. The transaction rolls back if a database operation fails. The successful redirect avoids reposting the form when the destination page is refreshed.

### 3.2 Finder reviews and approves a claim

Precondition: at least one pending claim exists on the finder's open found report. The finder reviews the private evidence before approving. Repeated read-only ownership checks inside the page/service are condensed below.

```mermaid
sequenceDiagram
    actor Finder
    participant Page as review-claims.php
    participant Service as ClaimService
    participant DB as Database
    Finder->>Page: GET report ID
    Page->>Page: Require login
    Page->>Service: finderReport() and listForReport()
    Service->>DB: Read report
    DB-->>Service: Report and author
    Service->>Service: Verify finder ownership
    Service->>DB: Read this report's claims
    DB-->>Service: Report and private claim details
    Service-->>Page: Authorized report and claims
    Page-->>Finder: Show escaped evidence and decision forms
    Finder->>Page: POST approve, claim ID, confirmation, CSRF token
    Page->>Page: Recheck finder, CSRF, report membership, confirmation
    Page->>Service: approve(claimId, sessionUserId)
    Service->>DB: Look up report ID before transaction
    DB-->>Service: Report ID
    Service->>DB: BEGIN and lock report, then claim FOR UPDATE
    DB-->>Service: Current report and claim states
    alt Finder authorized, report open, claim pending, different claimant
        Service->>DB: Check existing approved claim FOR UPDATE
        DB-->>Service: Existing approved claim, if any
        alt No approved claim exists
            Service->>DB: Approve chosen claim and close other pending claims
            Service->>DB: Set report status to reserved
            Service->>DB: COMMIT
            Service-->>Page: Success
            Page-->>Finder: 303 redirect to refreshed review page
        else An approved claim already exists
            Service->>DB: ROLLBACK
            Service-->>Page: DomainException with 409
            Page-->>Finder: Display existing-approval error
        end
    else Ownership or current-state check fails
        Service->>DB: ROLLBACK
        Service-->>Page: DomainException with 403 or 409
        Page-->>Finder: Display error with no saved decision
    end
```

The approval method also prevents approval on the finder's own behalf and checks for an existing approved claim while the report is locked. Every claim mutation locks the report first. This coordinates competing approvals, duplicate submissions, and a submission arriving during approval. A missing claim/report produces 404. Unexpected transaction failures roll back and produce a generic error response through the page helper.

Approval reserves the item. After the physical handover, a separate confirmed POST calls `markReturned(reportId, actorId)`. That method checks finder ownership, a reserved found report, and exactly one approved claim before updating the report to returned. The approved claim remains recorded as history.

## 4. Architectural design

### 4.1 Logical view

The logical model contains users, item reports, and ownership claims. Accounts identify the acting student. Report services manage public reports and author-specific operations. Claim services control private evidence, decisions, and return status. Search exposes the public report fields. PhotoStorage handles image validation and storage. Session and Database provide shared infrastructure.

The finder and claimant are roles determined by the relationship between an account and a report/claim. The server checks these relationships for each protected action.

### 4.2 Process view

Apache runs PHP for each HTTP request. The shared bootstrap starts the session; protected pages obtain the signed-in user ID. Request handlers validate input, CSRF, and action-specific permissions, then call a service. A service uses PDO to query or update MySQL/MariaDB. The page returns HTML, a redirect after a successful POST, or an image response from `photo.php`.

Multiple requests may reach the application concurrently. InnoDB transactions and a common report-row lock coordinate claim mutations. A conflicting request rechecks the latest state after obtaining that lock. Failed claim transactions roll back. Report insertion cleans up its newly saved photo if the database insert fails.

Photo files persist outside the website directory. Database records persist in MySQL/MariaDB. Sessions carry the authenticated user ID and CSRF token between requests. Each development PC has its own database and photo folder.

### 4.3 Development view

| Module/path | Contents and responsibility |
|---|---|
| Root PHP pages | HTML presentation and request handling: accounts, reporting, search, claims, and returns |
| `src/` | Application services, database connection, session support, and photo storage |
| `includes/bootstrap.php` | Shared session startup and input/output helpers |
| `includes/reports-bootstrap.php` | Report service loading, ID validation, and safe page errors |
| `includes/claims-bootstrap.php` | Required login, claim service loading, ID validation, and safe page errors |
| `includes/header.php`, `includes/footer.php`, `includes/claims-nav.php` | Shared layout and navigation |
| `assets/css/`, `assets/js/` | Styling and optional photo-preview behavior |
| `config/config.example.php` | Shareable configuration structure; each PC creates its own ignored `config.php` |
| `database/schema.sql` | Initial schema, relationships, and constraints |
| `scripts/` | Storage setup and CLI/browser verification commands |
| `docs/` | Requirements, design, module guidance, and acceptance checks |

GitHub tracks the source and documentation. Feature branches and pull requests allow separate changes to be reviewed before merging into main. Private configuration and real uploads remain local.

### 4.4 Physical view

The current deployment is a local XAMPP installation. The browser and server can run on the same development PC. The source is served by Apache from the project directory; PHP connects to the local database using the configured host and port.

| Component | Local location | Role |
|---|---|---|
| Browser | Developer/student PC | Requests pages and images, displays forms, sends HTTP requests |
| Apache and PHP | XAMPP; project at `C:/xampp/htdocs/campus-lost-and-found` | Executes handlers and services, manages sessions, serves responses |
| MySQL/MariaDB | XAMPP database service | Stores users, reports, and claims using InnoDB |
| Photo storage | Configured external folder, e.g. `C:/xampp/campus-lost-found-storage/items` | Stores validated images outside `htdocs` |
| Local configuration | `config/config.php` on each PC | Supplies database settings and the storage root |

GitHub is the source-control service used during development. It is outside the application's runtime path. A future hosted deployment would need its own environment configuration, HTTPS, permissions, backup arrangements, and deployment validation.

### 4.5 Architectural patterns and their purpose

The system uses a layered structure within a client-server application. The browser is the client. Apache/PHP and MySQL/MariaDB provide the application and persistence services. PHP pages combine presentation and request handling; service classes contain application rules, while Database and PhotoStorage handle their respective resources.

| Quality need | Supporting design decision |
|---|---|
| Maintainability | Shared bootstrap/layout, focused service classes, and a separate search service reduce repeated logic |
| Privacy and authorization | Session-derived actors, finder/author checks, protected claim queries, and escaped output |
| Data consistency | Prepared statements, InnoDB foreign keys, transactional decisions, and common report-row locking |
| Upload safety | Actual type/size checks, generated filenames, external storage, and controlled image serving |
| Team setup and repeatability | Configuration example, initial schema, storage setup command, and verification scripts |

## 5. Database structure

The schema uses InnoDB and `utf8mb4`. Primary keys are unsigned auto-increment integers. Fields are required except `photo_path`. Each `created_at` defaults to the current timestamp. Foreign keys restrict updates/deletion of referenced records.

### users

| Field | Type | Constraint |
|---|---|---|
| user_id | INT UNSIGNED | Primary key, auto-increment |
| name | VARCHAR(100) | Required |
| email | VARCHAR(255) | Required, unique |
| password_hash | VARCHAR(255) | Required |
| created_at | DATETIME | Default CURRENT_TIMESTAMP |

### item_reports

| Field | Type | Constraint |
|---|---|---|
| report_id | INT UNSIGNED | Primary key, auto-increment |
| user_id | INT UNSIGNED | Foreign key to users.user_id |
| item_name | VARCHAR(150) | Required |
| description | TEXT | Required |
| location | VARCHAR(200) | Required |
| event_date | DATE | Required |
| report_type | ENUM('lost','found') | Required |
| status | ENUM('open','reserved','returned','resolved') | Default 'open' |
| photo_path | VARCHAR(255) | Nullable |
| created_at | DATETIME | Default CURRENT_TIMESTAMP |

### claims

| Field | Type | Constraint |
|---|---|---|
| claim_id | INT UNSIGNED | Primary key, auto-increment |
| report_id | INT UNSIGNED | Foreign key to item_reports.report_id |
| claimant_id | INT UNSIGNED | Foreign key to users.user_id |
| identifying_detail | TEXT | Required; private to claimant and finder |
| status | ENUM('pending','approved','rejected','closed') | Default 'pending' |
| created_at | DATETIME | Default CURRENT_TIMESTAMP |

Application checks enforce permissions and allowed transitions. New reports start open; new claims start pending. Email uniqueness and referential integrity are also enforced by the database.

## 6. State transitions and permissions

| Record | Current state | Action | Next state | Required actor/rule |
|---|---|---|---|---|
| Lost report | open | Confirm recovery | resolved | Report author |
| Found report | open | Approve a pending claim | reserved | Finder; ownership evidence confirmed |
| Found report | reserved | Confirm handover | returned | Finder; exactly one approved claim |
| Claim | pending | Approve | approved | Finder; report remains eligible at transaction time |
| Claim | pending | Reject | rejected | Finder; report is an open found report |
| Competing claims | pending | Another claim is approved | closed | Same approval transaction |

A rejected claimant may submit a new claim while the report remains open; the original rejection stays recorded. Approved, rejected, and closed claims retain their decisions. The initial scope provides final approval and completed report states. GET requests display data; state-changing handlers require POST and a valid CSRF token.

## 7. Photos and local storage

Each report allows one optional JPG or PNG up to 5 MB (5,242,880 bytes). `ReportService::create()` validates the report fields before saving a photo. `PhotoStorage::save()` checks the PHP upload result, actual byte size, MIME type, and image information, then assigns a random filename. Validation is part of `save()`.

The configured storage root contains an `items` folder outside `htdocs`. The database stores a relative path such as `items/0123456789abcdef0123456789abcdef.png`. `photo.php` takes a report ID, looks up its saved path, verifies that the path stays inside the configured image folder, and serves supported image content with a fixed image MIME type and `nosniff` header. Public details/search show a placeholder when no photo is attached.

If inserting a report fails after saving a new image, the service attempts to delete that new image and logs cleanup failures. Existing photos are preserved. The [storage setup command](../scripts/setup-storage.php) creates the configured folder and verifies CLI write/remove access. The [browser setup check](../scripts/checklocal.php) checks Apache's access separately.

Photos and report descriptions are public. Students should keep one identifying detail out of public text/images so an owner can provide it privately. Passwords, local configuration, and real uploads are excluded from public responses or source control as appropriate.

## 8. Screens and routes

| Screen/route | Main actions |
|---|---|
| `index.php` | Introduction and workflow explanation |
| `register.php`, `login.php`, `logout.php` | Account registration, login, and POST logout |
| `search.php` | Public search/filtering, thumbnails, and detail links |
| `report.php` | Signed-in lost/found report form with optional photo preview |
| `item.php?report_id=ID` | Public details/photo, eligible claim link, or finder review link |
| `my-reports.php` | Own reports, lost recovery action, and found-report review links |
| `claim.php?report_id=ID` | Private ownership-evidence form |
| `my-claims.php` | Own evidence, claim decisions, and report handover status |
| `manage-found.php` | Own found reports and pending claim counts |
| `review-claims.php?report_id=ID` | Finder-only evidence review, approval/rejection, and return confirmation |
| `photo.php?report_id=ID` | Public controlled image response |

## 9. Verification and report handoff

This document was checked against the class declarations, request handlers, and schema at the source revision above. Diagram review confirms the implemented return types, separate search class, session helpers, and transaction ordering. It does not replace application acceptance testing.

- [Requirements and acceptance criteria](requirements.md) define the intended behavior.
- [Accounts](accounts.md), [reports/photos](reports.md), and [claims/returns](claims.md) contain module guidance and local acceptance checklists.
- [Report/search integration checks](report-search-checks.md) explain the rollback-safe CLI test; [scripts/check-search.php](../scripts/check-search.php) checks search behavior.
- [Setup instructions](setup.md) cover configuration, storage, and environment verification.

For the final course report, use Sections 1-3 of this document for system boundaries, structural models, and interactions. Section 4 supplies the four architectural views and pattern justification. Keep actual test results, environment versions, team review evidence, and remaining limitations in the testing section of the report.
