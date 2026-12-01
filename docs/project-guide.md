# Understanding the project

This guide explains the project before preparing slides or a demonstration. It describes the team's recorded responsibilities, not a claim that every line was written without assistance.

## The main idea

A student posts a lost or found report. Another student can search for it and, for a found item, send a private identifying detail. The finder decides whether the evidence supports the claim. Approval reserves the item. A separate confirmation after the real handover marks it returned. A lost-report author can mark their own report resolved after recovery.

The website records information and decisions. It does not automatically prove ownership or arrange the physical handover. Finder and claimant are roles of the same student account type.

## How the software engineering work fits together

We recorded requirements, designed the data and interactions, divided feature work, integrated it through GitHub and checked the completed workflow. For example, the requirement that only the finder can approve a claim appears in the design as a report author relationship, in code as an ownership check, and in testing as an unrelated account being rejected.

Incremental development means adding usable behavior in stages. Accounts came first. Reports, photos and search then used those accounts. Claims and returns used both accounts and reports. Each increment may contain several commits and pull requests; a commit is a saved change, not automatically a whole increment. Later improvements can extend the working version.

## Each member's contribution

Dipesh handled the shared foundation, layout, search and integration. Search connects students to the stored reports through item names, report types and statuses. As team lead, he also managed the requirements and pull-request merges. He should be able to explain how the features connect and why shared helpers reduce repeated code.

Sajan handled accounts, sessions and setup diagnostics. Login identifies the student. A session remembers that identity between requests, while permission checks decide which actions that student may perform. His setup work helps distinguish database problems from missing or unwritable photo storage. He should be able to show registration, a rejected password, successful login and logout.

Surya handled reports, photos and item details. The database stores the report and its photo reference; the image itself is a separate file. His feature checks report fields and uploads before accepting them. He should understand reports without photos, actual file-type checks and the need to remove a new image if saving its report fails.

Shiva handled private claims, decisions and returns. His feature checks who can act and which status changes are allowed. A pending claim is undecided; approval reserves the report; handover confirmation makes it returned. He should understand why evidence stays private and why two approvals must not create two accepted owners.

## Reading the repository

| Location | What to look for |
|---|---|
| Root PHP pages | Forms, results and request handling |
| `src/` | Classes containing account, report, search, claim and storage rules |
| `includes/` | Shared setup, helpers, navigation and layout |
| `assets/` | Styles and the optional photo preview |
| `database/` and `config/` | Initial schema and configuration example |
| `scripts/` | Setup and repeatable checking tools |
| `docs/` and `submission/` | Explanations, diagrams, testing instructions and the report |

GitHub stores source and development history. XAMPP runs the website. Each PC has its own private configuration, database and photos. A pull does not copy another member's local data.

The UML class diagram explains the record relationships. The PHP class diagram explains code responsibilities. A sequence diagram follows one request from top to bottom. GitHub renders these diagrams from Mermaid text in [design.md](design.md).

## Preparing to present

Each member should demonstrate their feature and explain one accepted action and one rejected action. Use two test accounts for the found-wallet example. Keep one identifying detail out of the public report, submit it privately, approve the claim and show that reservation and return are separate steps.

Use [testing.md](testing.md) for Windows XAMPP checks and result recording. Describe only tests actually performed. Additional assisted review results are kept separately in [review-notes.md](review-notes.md). The project did not use formal Scrum ceremonies, test-first development or an automatic CI/CD pipeline. ChatGPT assisted with code and documents; the team is responsible for understanding and demonstrating the submission.
