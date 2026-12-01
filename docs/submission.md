# Submission guide

The project submission uses the professor's eight-section Software Engineering Project Documentation template. The main report is [final-report.md](final-report.md); the `submission` folder contains the printable and editable versions.

## Contents of the final package

- The application source and assets.
- The initial database schema and example configuration.
- Setup, module, design, testing, reuse/license, and maintenance documents.
- The final report as Markdown, PDF, and Word.
- UML diagrams, the Windows testing guide and separate assisted review records.

The package excludes Git internals, local configuration, test databases, real uploads, temporary session files, and tool installations. The application creates photo storage through `scripts/setup-storage.php` on each PC; empty folders do not need to be copied manually.

## Before uploading

1. Confirm the instructor's name on the report cover. The prepared cover uses "Software Engineering Instructor" until the name is supplied.
2. Confirm the deadline and any separate presentation or screenshot instructions on the course submission page.
3. Open the PDF and verify the four student names and IDs.
4. Keep the Windows workflow confirmation accurate. Add individual screenshots or logs if the instructor asks for them.
5. Check that the source can be set up using the included README and schema on a fresh installation.

Name the ZIP `Campus_Lost_and_Found_System_20244136.zip`, following the project-title and team-leader-ID naming rule.

## Short demonstration

Use one finder account and a different claimant account. Post a found wallet with a dummy photo, search for it, submit a private identifying detail, and approve it as the finder. Show that approval reserves the item. Confirm the physical handover separately and show the returned status. Explain that real handover and communication happen outside this version of the website.

For questions about the diagrams, start with [Section 7 of the design guide](design.md#7-explaining-the-design). Explain the roles and arrows before discussing smaller implementation details.
