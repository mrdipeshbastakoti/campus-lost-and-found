# System design - Campus Lost and Found

This document explains the completed accounts, reports, search, and claims features. The diagrams show the main ideas; smaller implementation details are left in the source code. The tested code revision and results are recorded in [testing.md](testing.md).

## 1. What the system does

Students can report a lost or found belonging, search reports, and claim a found item by sending private identifying details.

- A visitor can search and view public reports.
- A signed-in student can create reports and manage their own reports.
- A claimant is a student asking for an item posted by another student.
- A finder is the student who posted a found item and reviews its claims.

Finder and claimant are roles during an action. They use the same type of student account.

The website stores reports, checks permissions, and records claim decisions. Students arrange the physical handover themselves. After the handover, the finder marks the item as returned. Chat, automatic matching, and notifications are possible future additions.

## 2. Class diagrams

### 2.1 Main information in the system

This is a conceptual class diagram of the information stored in the three database tables. These are record concepts, not three PHP classes. Only some fields are shown.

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

One user can post many reports and submit many claims. Each report belongs to one user. Each claim belongs to one report and one claimant. `1` means one; `0..*` means zero or many.

The database stores the links using `item_reports.user_id`, `claims.report_id`, and `claims.claimant_id`. The complete fields and relationships are in [database/schema.sql](../database/schema.sql).

### 2.2 PHP classes in the code

These are the actual PHP classes. The diagram lists selected public method names rather than full declarations. Parameters, return types, static notation, constructors, and private details are omitted. `+` means a public method. An arrow points to a class that another class uses.

```mermaid
classDiagram
    direction TB
    class AuthService {
        +register()
        +login()
        +logout()
    }
    class Session {
        +start()
        +csrfToken()
        +validCsrf()
    }
    class ReportService {
        +create()
        +findById()
        +markResolved()
    }
    class ReportSearch {
        +search()
    }
    class ClaimService {
        +submit()
        +approve()
        +reject()
        +markReturned()
    }
    class PhotoStorage {
        +save()
        +path()
        +delete()
    }
    class Database {
        +connect()
    }
    AuthService ..> Database : uses
    ReportService ..> Database : uses
    ReportSearch ..> Database : uses
    ClaimService ..> Database : uses
    ReportService --> PhotoStorage : uses
```

`Session` is called by the shared setup code and PHP pages. Those files are outside this class diagram.

| Class | What it does | Source |
|---|---|---|
| AuthService | Registers users, checks login details, and signs users out | [AuthService.php](../src/AuthService.php) |
| Session | Starts the session and checks form security tokens | [Session.php](../src/Session.php) |
| ReportService | Creates reports, loads report details, and records recovery of lost items | [ReportService.php](../src/ReportService.php) |
| ReportSearch | Searches item names and applies type/status filters | [ReportSearch.php](../src/ReportSearch.php) |
| ClaimService | Saves claims, checks who can review them, and records decisions and returns | [ClaimService.php](../src/ClaimService.php) |
| PhotoStorage | Checks uploaded images, saves them, and finds their file paths | [PhotoStorage.php](../src/PhotoStorage.php) |
| Database | Provides the connection to MySQL/MariaDB | [Database.php](../src/Database.php) |

## 3. Sequence diagrams

A sequence diagram shows the order of actions. Read from top to bottom. Solid arrows show requests or actions; dashed arrows show responses.

The following diagrams show successful actions. Login checks, database queries, and error handling are grouped into short steps. Here, Database means the MySQL/MariaDB server; the PHP `Database` class supplies its connection.

### 3.1 A student submits a claim

Example: a student recognises a found wallet and describes a private detail that was not included in the public report.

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

The identifying detail must contain 10-2,000 characters. A student cannot claim their own report or submit another pending claim for the same item. Invalid input or a failed check produces an error instead of saving a claim. Only the claimant and the finder can view the private evidence through their respective pages.

### 3.2 The finder approves a claim

The finder first reads the private evidence on their review page. The diagram starts when they confirm approval.

```mermaid
sequenceDiagram
    actor Finder
    participant Page as review-claims.php
    participant Service as ClaimService
    participant DB as Database
    Finder->>Page: Confirm approval of a claim
    Page->>Page: Check login, permission, token, and confirmation
    Page->>Service: Call approve() with the signed-in user ID
    Service->>DB: Find report ID and lock report then claim
    DB-->>Service: Current report and claim
    Service->>Service: Check finder, open report, and pending claim
    Service->>DB: Check for an existing approved claim
    DB-->>Service: No approved claim exists
    Service->>DB: Approve this claim, close other pending claims, reserve item
    DB-->>Service: Changes saved after commit
    Service-->>Page: Approval completed
    Page-->>Finder: Redirect to the updated review page
```

Approval is allowed only for the finder of that report. It cannot approve a claim on the finder's own behalf. If a check fails, the decision is not saved.

The related database changes use a transaction: they are saved together or rolled back together. The report row is locked before the claim row. Other claim changes for that report must wait and then check its latest state. This prevents two approval requests from approving different claims.

After the real handover, the finder separately confirms return. `markReturned()` checks ownership, a reserved report, and exactly one approved claim before marking the report returned.

## 4. Architecture

### 4.1 Logical view - what the main parts do

The system has accounts, reports, search, claims, and photo storage. Accounts identify students. Reports describe belongings. Search helps students find reports. Claims handle ownership checks and returns. Photo storage handles uploaded images.

### 4.2 Process view - what happens during a request

The browser sends a request to Apache. PHP checks the submitted data and calls the required service. The service reads or updates the database. PHP then sends a page, image, or redirect back to the browser.

A session keeps the user signed in between requests. Claim transactions keep related updates consistent when requests arrive together.

### 4.3 Development view - how the files are organised

| Location | Purpose |
|---|---|
| Root PHP pages | Show forms/results and handle requests |
| `src/` | Contains the PHP classes in the diagram |
| `includes/` | Contains shared setup, helpers, header, footer, and navigation |
| `assets/` | Contains CSS and JavaScript |
| `config/` | Contains the example configuration and each PC's private settings |
| `database/` | Contains the initial database schema |
| `scripts/` | Contains setup and checking scripts |
| `docs/` | Contains requirements, design, and module instructions |

Team members use branches and pull requests on GitHub. Changes are reviewed before merging into main.

### 4.4 Physical view - where the system runs

The current project runs locally using XAMPP. The browser, Apache/PHP, and database can all run on the same PC.

| Part | Location |
|---|---|
| Browser | The student's PC |
| Apache/PHP website | `C:/xampp/htdocs/campus-lost-and-found` |
| MySQL/MariaDB | XAMPP database service |
| Photos | An external folder, for example `C:/xampp/campus-lost-found-storage/items` |
| Local settings | `config/config.php` on each PC |

GitHub stores the project source. XAMPP runs the PHP website. Each team member sets up their own database, configuration, and photo folder.

### 4.5 Why this structure was used

The project uses a client-server structure: the browser requests work from the PHP server. The code also separates page handling, application rules, and storage responsibilities.

PHP pages show forms and handle requests. Service classes apply rules. Database and PhotoStorage handle stored data and images. This makes a change easier to locate and reduces repeated code.

## 5. Database and status rules

| Table | Main information |
|---|---|
| `users` | Student name, unique email, and password hash |
| `item_reports` | Author, item name, description, location, date, lost/found type, status, and optional photo path |
| `claims` | Report, claimant, private identifying detail, and claim status |

Foreign keys link reports and claims to their users and link each claim to its report. The database uses InnoDB, which supports these relationships and transactions.

| Record | Action | Status change |
|---|---|---|
| Lost report | Its author confirms recovery | open to resolved |
| Found report | Its finder approves a claim | open to reserved |
| Found report | Its finder confirms handover | reserved to returned |
| Claim | Finder approves or rejects it | pending to approved or rejected |
| Other pending claims for the same report | One claim is approved | pending to closed |

A new report starts open. A new claim starts pending. A rejected student may submit a new claim while the report remains open. Earlier decisions stay recorded.

## 6. Photos and access checks

- A report can have one optional JPG or PNG up to 5 MB.
- PHP checks the actual image type and size, then generates a random filename.
- Images are stored outside `htdocs`. The database stores their relative paths.
- `photo.php` loads the image belonging to a report and checks its saved path.
- If saving a report fails after uploading its image, the service attempts to remove that new image and logs any cleanup failure.
- Public reports and photos can be viewed without signing in. Private claim details require the correct signed-in user.
- State-changing forms use POST and a CSRF token. This token helps reject form submissions that did not come from the user's session.

Students should leave one identifying detail out of the public report so an owner can describe it privately.

## 7. Explaining the design

A short explanation of the project:

> Our website helps students report and search for lost belongings. We store users, item reports, and claims. A student can claim a found item by giving private identifying details. The finder reviews the claim and records the return after handing over the item. PHP classes separate account, report, search, claim, and photo work. The website runs locally on XAMPP with a MySQL/MariaDB database.

To explain a diagram, start with what it represents. For the first class diagram, explain users, reports, claims, and the one-to-many relationships. For the PHP class diagram, explain each class's job. For a sequence diagram, follow the arrows from top to bottom using the wallet example.

The diagrams use Mermaid text inside this Markdown file. GitHub turns that text into boxes and arrows. To edit them, open the file's source, change a label or relationship inside a `mermaid` block, and check the preview.

For example, this line means one user can post zero or many reports:

```text
User "1" -- "0..*" ItemReport : posts
```

## 8. Related documents and checks

- [Requirements](requirements.md) describe the required features.
- [Setup](setup.md) explains the local configuration and storage.
- [Accounts](accounts.md), [reports/photos](reports.md), and [claims/returns](claims.md) explain the modules and their acceptance checks.
- [Report/search checks](report-search-checks.md) explain the integration checking script.

This design describes the source code. Actual test results and local environment details should be recorded separately. Reviewing a diagram does not prove that the application passed its tests.
