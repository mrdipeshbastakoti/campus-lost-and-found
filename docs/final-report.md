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

Our website gives students one place to report and search for lost belongings. A student who recognises a found item can send private identifying details. The finder reviews the evidence, decides the claim and records the return after handover.

This is a generic campus product prototype with Dong-Eui University branding. It could be adapted for another campus. It is a course project, not an official university service commissioned by the university.

The current version runs locally on Windows using XAMPP, PHP and MySQL/MariaDB. It includes accounts, reports, optional photos, search, private claims and recovery status. Communication and physical handover happen outside the website. Chat, notifications and automatic matching are future options.

## 2 Software Process and Agile Methodology

We used incremental development so later features could build on working earlier features. An increment adds usable behavior; it can contain several commits.

| Increment | Added behavior | Repository evidence |
|---|---|---|
| 1 Accounts | Registration, login, logout and sessions | PR 3 |
| 2 Reports and search | Reports, photos, item details, filters and lost-item recovery | PRs 4 and 7 |
| 3 Claims and returns | Private evidence, decisions, reservation and confirmed return | PR 8 |

Accounts identify the author of a report and the student submitting a claim. Claims therefore depend on both accounts and reports. Earlier features remain available when the next increment is added. PRs 1 and 2 provided the foundation and layout; PRs 9-11 improved setup and integration checks.

We divided the work by feature, as shown on the cover. Dipesh managed shared requirements and merges. Coordination focused on which features were ready and which depended on other work. We used branches, pull requests and relevant checks. User stories explain the needs behind the requirements. We did not use formal Scrum ceremonies or test-first development.

## 3 Requirements Engineering

### User requirements

We discussed requirements within the team and recorded them in `docs/requirements.md`. The stories below explain student needs. Formal classmate interviews were not recorded.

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

A visitor can browse and search. A signed-in student can create reports. A finder is the author of a found report; a claimant is a student asking for that item. These are roles of the same account type. The system includes the pages, PHP services, database and photo storage. Physical handover is outside its boundary.

### Class diagram

The diagram describes the records stored in the three tables. Each report has one author. Each claim has one report and one claimant. One user can have many reports and claims. The PHP services handle these records as arrays and IDs rather than separate User or ItemReport objects.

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

The full fields and foreign keys are in `database/schema.sql`. The actual PHP service classes are explained in Section 6 and `docs/design.md`.

### Sequence diagram

This example follows a student submitting private evidence for a found wallet. Read the arrows from top to bottom.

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

Invalid evidence, the student's own report, a report that is no longer open or an existing pending claim causes rejection. Only the claimant and finder can read their shared evidence. Later, finder approval reserves the report and closes other pending claims. A separate handover confirmation marks the report returned.

## 5 Architectural Design

The system uses a client-server structure with separate page, service and storage responsibilities. This keeps rules easier to find and shared code easier to maintain.

| View | Our system |
|---|---|
| Logical | Accounts identify students; reports describe items; search finds reports; claims record evidence and decisions. |
| Process | The browser sends a request. PHP checks input and permission, calls a service, accesses the database and returns a page or redirect. |
| Development | Root pages handle requests. `src/` contains services. `includes/` shares setup and layout. `assets/` contains styles and the photo preview. |
| Physical | The browser, Apache/PHP and database run locally on a Windows XAMPP PC. Photos stay outside `htdocs`. |

Sessions remember the signed-in student. Prepared queries and escaped output handle user input. Ownership checks protect private actions. Claim transactions save related decisions together and lock the report before changing its claims, preventing conflicting approvals. Each teammate keeps their own private settings, database and photos. GitHub stores source and history; it does not run PHP.

## 6 Design Implementation and Reuse

### From design to code

The conceptual records are stored in `users`, `item_reports` and `claims`. PHP service classes contain the rules used by the pages.

| PHP class | Responsibility |
|---|---|
| AuthService and Session | Registration, login, logout, session identity and form tokens |
| ReportService | Creating reports, loading details and recording recovery |
| ReportSearch | Public item-name search and filters |
| ClaimService | Private claims, decisions and confirmed returns |
| PhotoStorage and Database | Image validation/storage and the PDO database connection |

Private helper methods keep repeated checks inside their service. Pages display results or handled errors. The class diagram in `docs/design.md` shows the code dependencies.

### Reuse and licenses

We reused PHP sessions, PDO, password functions and image inspection instead of writing those low-level features ourselves. Apache serves the website and MariaDB stores the data. No external API or application framework is required.

| Software | License record |
|---|---|
| PHP | Check the installed release notices. The reviewed 8.4.27 package has PHP 3.01, Zend Engine and bundled-component notices. |
| Apache HTTP Server | Apache License 2.0 |
| MariaDB and Git | GPL version 2 |
| XAMPP | GPL compilation; included products keep their own licenses |
| Mermaid | MIT |

The submission contains our source and documents, not copies of these tools or installers. We keep official links and version details in `docs/reuse-and-licenses.md`. If a later release bundles another library, its license conditions and notices must be checked. The team has not assigned an open-source reuse license to its own application.

### Version control and integration

Members used feature branches such as `feature/accounts` and `feature/claims-and-returns`. Pull requests brought completed work into main, with Dipesh managing integration. For overlapping edits, compare the intended behavior, keep the required changes and rerun the relevant checks before merging.

During reporting work, two files reached main before the feature was ready. PRs 5 and 6 preserved the work on its branch and corrected the placement before PR 7 integrated the complete feature. The original history was retained. Local configuration and real uploads stay out of Git; the configuration example and initial schema are tracked.

## 7 Software Testing and Validation

### Local testing

The team uses Windows XAMPP. On 30 November 2026, Dipesh confirmed that all four members completed report creation, claim submission, approval and return. This is team-reported confirmation of the main workflow; individual logs and every invalid-input case were not recorded for each PC.

The checklists cover account actions, valid and invalid reports, photos, search, private evidence, permissions and status changes. For example, a finder can approve a claim, while another account must be rejected. Approval should reserve the item; only handover confirmation should mark it returned. Record actual outcomes after running the checks rather than treating a checklist as proof of success.

The repository also includes plain PHP scripts for search, report/search integration and claims. Run them from the VS Code terminal using XAMPP's PHP. They create temporary records and clean them up. They complement browser testing; they do not test every upload or page interaction. `docs/testing.md` gives the commands and a result-recording format.

### Quality review

We used feature branches, pull requests and relevant checks when integrating work. We did not use PHPUnit, Selenium, test-driven development or an automatic CI/CD pipeline. Reviewing a change includes checking its input validation, permissions and effect on existing features.

Additional ChatGPT-assisted review results are preserved separately in `docs/review-notes.md` and `docs/verification-results.json`. Those records are not tests personally run by the team on Windows. Production load, accessibility and backup recovery have not been formally tested.

## 8 Software Evolution and Maintenance

### Refactoring

Refactoring improves internal code without changing its external behavior. Search now uses the shared `escape()` helper instead of repeating the same function. Claim approval and rejection share their finder and state checks through `lockClaimContext()`. These changes reduce duplication while preserving the public operations.

### Three-year plan and handoff

| Period | Planned work |
|---|---|
| Year 1 | Fix defects, update supported software, review permissions and establish database/photo backups. |
| Year 2 | Add pagination if needed; agree requirements and privacy rules before new features such as notifications. |
| Year 3 | Review usage and hosting needs, update the guides and hand the project to a new maintainer. |

These are plans, not implemented features. A new team needs source history, setup instructions, the configuration example, schema and future migrations, requirements, design, module guides and test records. Existing data needs a database backup and matching photo folder. Credentials must be shared privately. `docs/maintenance.md` explains handoff and restore steps.

## References and development support

This report follows the professor's Software Engineering Project Documentation template. Requirements, design and module guides are in `docs/`; commits and pull requests record the development work. Official software license links are listed in `docs/reuse-and-licenses.md`.

ChatGPT assisted with parts of the code, checking scripts, diagrams and documentation. Team members committed their assigned feature work, and Dipesh managed integration. The team is responsible for understanding and demonstrating the submitted system.
