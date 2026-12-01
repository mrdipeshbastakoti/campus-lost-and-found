# Additional review notes

These notes describe the separate ChatGPT-assisted review recorded on 30 November 2026. They are supporting information, not a record of tests personally run by the team on Windows. The team's testing and local instructions are in [testing.md](testing.md).

## Saved results

The review used Debian GNU/Linux 13, PHP 8.4.27, MariaDB 11.8.9 and PHP's development server, with a separate test database and photo folder. The original [verification-results.json](verification-results.json) is kept unchanged. It identifies the reviewed code revision, file hashes and case results.

| Check | Recorded result |
|---|---|
| PHP syntax | 34 files passed |
| Search script | 21 checks passed |
| Report and search script | 29 checks passed |
| Claims script | 28 checks passed |
| Web requests and competing requests | 112 checks passed |
| Mermaid source | Six diagrams parsed |

The three service scripts account for 78 assertions. The separate web review adds 112, giving 190 assertions. Syntax checks and diagram parsing are separate counts. Earlier module notes also recorded eight syntax-checked account files and 32 account HTTP/database checks; these are an earlier review result and are not added to that total.

The web review included uploads, invalid forms, private evidence and competing claim decisions. Its extra request harness is not committed with the application, so the four commands in the testing guide do not reproduce all 112 web assertions. The committed service scripts can be run locally.

These results apply to the recorded review, not every PC or later change. They do not establish that the team used this environment or performed production load, accessibility or backup-recovery testing. No additional review run was performed for the documentation simplification.
